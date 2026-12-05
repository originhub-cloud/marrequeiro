<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Armazenamento seguro de arquivos enviados.
 * - MIME detectado pelo conteúdo (finfo), nunca pela extensão informada pelo cliente
 * - nome aleatório + extensão derivada do MIME real
 * - disco privado (fora do diretório público)
 * - imagens públicas são re-codificadas (remove EXIF/GPS e payloads embutidos)
 */
class UploadService
{
    /** Mapa MIME => [tipo, extensão] a partir da configuração */
    public static function allowedMimes(): array
    {
        $map = [];
        foreach (config('voz.uploads.types') as $type => $def) {
            foreach ($def['mimes'] as $mime => $ext) {
                $map[$mime] ??= [$type, $ext];
            }
        }

        return $map;
    }

    /** Extensões aceitas (para o atributo accept do input e regra mimes) */
    public static function allowedExtensions(): array
    {
        $ext = [];
        foreach (config('voz.uploads.types') as $def) {
            $ext = array_merge($ext, array_values($def['mimes']));
        }

        return array_values(array_unique(array_merge($ext, ['jpeg', 'mpeg', 'mpga', 'oga', 'opus', 'qt'])));
    }

    public static function realMime(UploadedFile $file): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) $finfo->file($file->getRealPath());
    }

    /**
     * Classifica e valida um arquivo de evidência.
     *
     * @return array{type:string, ext:string, mime:string}
     */
    public static function classify(UploadedFile $file, string $field = 'attachments'): array
    {
        $mime = self::realMime($file);
        $map = self::allowedMimes();

        if (! isset($map[$mime])) {
            throw ValidationException::withMessages([$field => "O arquivo \"{$file->getClientOriginalName()}\" não é de um tipo permitido (fotos, vídeos, áudios ou PDF)."]);
        }

        [$type, $ext] = $map[$mime];
        $maxKb = (int) config("voz.uploads.types.{$type}.max_kb");
        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([$field => "O arquivo \"{$file->getClientOriginalName()}\" excede o limite de ".\App\Support\Format::bytes($maxKb * 1024).' para '.mb_strtolower(config("voz.uploads.types.{$type}.label")).'.']);
        }

        if ($type === 'document' && ! self::looksLikeSafePdf($file)) {
            throw ValidationException::withMessages([$field => "O PDF \"{$file->getClientOriginalName()}\" contém conteúdo ativo (JavaScript) e foi recusado por segurança."]);
        }

        return ['type' => $type, 'ext' => $ext, 'mime' => $mime];
    }

    /** Rejeita PDFs com JavaScript/ações automáticas embutidas */
    protected static function looksLikeSafePdf(UploadedFile $file): bool
    {
        $content = file_get_contents($file->getRealPath(), false, null, 0, 5 * 1024 * 1024);
        if ($content === false || ! str_starts_with(ltrim($content), '%PDF')) {
            return false;
        }

        return ! preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction\s*<<[^>]*?/JS)#i', $content);
    }

    /** Salva no disco privado com nome aleatório */
    public static function storePrivate(UploadedFile $file, string $directory, string $ext): string
    {
        $name = Str::uuid()->toString().'.'.$ext;

        return Storage::disk(config('voz.private_disk'))->putFileAs($directory, $file, $name);
    }

    /**
     * Re-codifica uma imagem (JPEG) removendo metadados (EXIF, GPS) e redimensionando.
     * Retorna os bytes do JPEG.
     */
    public static function reencodeJpeg(string $absolutePath, int $maxWidth = 1600): string
    {
        $data = @file_get_contents($absolutePath);
        $img = $data !== false ? @imagecreatefromstring($data) : false;
        if (! $img) {
            throw ValidationException::withMessages(['image' => 'Não foi possível processar a imagem enviada.']);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        if ($w > $maxWidth) {
            $nh = (int) round($h * $maxWidth / $w);
            $resized = imagecreatetruecolor($maxWidth, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }

        ob_start();
        imagejpeg($img, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($img);

        return $jpeg;
    }

    /**
     * Re-codifica uma imagem removendo metadados e grava no disco público.
     * Retorna o caminho relativo no disco público.
     */
    public static function publishImageFromPath(string $absolutePath, string $directory, int $maxWidth = 1600): string
    {
        $jpeg = self::reencodeJpeg($absolutePath, $maxWidth);
        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.jpg';
        Storage::disk(config('voz.public_disk'))->put($path, $jpeg);

        return $path;
    }

    public static function publishUploadedImage(UploadedFile $file, string $directory): string
    {
        $mime = self::realMime($file);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['image' => 'Envie uma imagem JPG, PNG ou WEBP.']);
        }

        return self::publishImageFromPath($file->getRealPath(), $directory);
    }

    /** Documentos administrativos (comprovantes, respostas oficiais): PDF ou imagem */
    public static function storeAdminDocument(UploadedFile $file, string $directory): array
    {
        $mime = self::realMime($file);
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (! isset($allowed[$mime])) {
            throw ValidationException::withMessages(['documents' => "O arquivo \"{$file->getClientOriginalName()}\" deve ser PDF ou imagem."]);
        }
        if ($mime === 'application/pdf' && ! self::looksLikeSafePdf($file)) {
            throw ValidationException::withMessages(['documents' => "O PDF \"{$file->getClientOriginalName()}\" contém conteúdo ativo e foi recusado."]);
        }

        return [
            'disk' => config('voz.private_disk'),
            'path' => self::storePrivate($file, $directory, $allowed[$mime]),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }
}

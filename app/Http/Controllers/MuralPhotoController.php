<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Services\UploadService;
use Illuminate\Support\Facades\Storage;

/**
 * Foto de uma reclamação exibida nos cards do mural e da página inicial.
 * O original continua privado: o site recebe uma cópia reprocessada (sem EXIF/GPS),
 * e a permissão é conferida a cada pedido (retirar do mural no painel tem efeito imediato).
 */
class MuralPhotoController extends Controller
{
    public function __invoke(ComplaintAttachment $attachment)
    {
        abort_unless($attachment->isImage(), 404);

        $allowed = Complaint::publiclyShareable()->whereKey($attachment->complaint_id)
            ->where(fn ($q) => $q->where(fn ($m) => $m->open()->whereNotNull('mural_approved_at'))
                ->orWhereHas('communityPosts', fn ($p) => $p->published()))
            ->exists();
        abort_unless($allowed, 404);

        $source = Storage::disk($attachment->disk);
        abort_unless($source->exists($attachment->path), 404);

        $cache = Storage::disk(config('voz.private_disk'));
        $cached = "mural-cache/{$attachment->id}.jpg";
        if (! $cache->exists($cached)) {
            try {
                $cache->put($cached, UploadService::reencodeJpeg($source->path($attachment->path), 1000));
            } catch (\Throwable) {
                abort(404);
            }
        }

        return response($cache->get($cached), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\CommunityPost;
use App\Models\CommunityPostSupport;
use App\Models\ComplaintAttachment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommunityService
{
    /** Arredonda coordenadas para não expor a localização exata (~110 m) */
    public static function approximate(?float $coord): ?float
    {
        return $coord === null ? null : round($coord, (int) config('voz.map.public_precision', 3));
    }

    public function save(CommunityPost $post, array $data): CommunityPost
    {
        $data['latitude'] = self::approximate(isset($data['latitude']) ? (float) $data['latitude'] : null);
        $data['longitude'] = self::approximate(isset($data['longitude']) ? (float) $data['longitude'] : null);

        $wasPublished = $post->exists && $post->is_published;
        $oldStatus = $post->status;
        $post->fill($data);

        if (! $post->exists) {
            $post->slug = $this->slug($post->title);
        }

        if ($post->is_published && ! $wasPublished) {
            $post->published_at ??= now();
            $post->approved_by = Auth::id();
        }

        $post->save();

        if ($post->wasRecentlyCreated || ($oldStatus && $oldStatus !== $post->status)) {
            $post->updates()->create([
                'user_id' => Auth::id(),
                'status' => $post->status,
                'body' => $post->wasRecentlyCreated ? 'Demanda publicada no mural da comunidade.' : 'Status atualizado para: '.$post->status->label().'.',
            ]);
        }

        AuditLogger::log($post->wasRecentlyCreated ? 'community.create' : 'community.update', $post, "Publicação do mural: {$post->title}".($post->is_published ? ' (publicada)' : ' (não publicada)'));

        return $post;
    }

    protected function slug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 150, '') ?: 'demanda';
        $slug = $base;
        $i = 2;
        while (CommunityPost::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Publica uma foto de evidência já autorizada (re-codificada, sem metadados/GPS) */
    public function addImageFromAttachment(CommunityPost $post, ComplaintAttachment $attachment, string $kind = 'general'): void
    {
        if (! $attachment->isImage()) {
            return;
        }
        $absolute = Storage::disk($attachment->disk)->path($attachment->path);
        $path = UploadService::publishImageFromPath($absolute, "community/{$post->id}");
        $post->images()->create(['path' => $path, 'kind' => $kind]);
        $attachment->update(['is_authorized' => true]);
    }

    public function addUploadedImage(CommunityPost $post, UploadedFile $file, string $kind = 'general', ?string $caption = null): void
    {
        $path = UploadService::publishUploadedImage($file, "community/{$post->id}");
        $post->images()->create(['path' => $path, 'kind' => $kind, 'caption' => $caption]);
    }

    /** Um apoio por usuário; idempotente e protegido contra corrida pela chave única */
    public function support(CommunityPost $post, User $user): bool
    {
        if (CommunityPostSupport::where('community_post_id', $post->id)->where('user_id', $user->id)->exists()) {
            return false;
        }

        try {
            DB::transaction(function () use ($post, $user) {
                CommunityPostSupport::create(['community_post_id' => $post->id, 'user_id' => $user->id]);
                $post->increment('supports_count');
            });

            return true;
        } catch (QueryException) {
            return false; // já apoiava
        }
    }

    public function unsupport(CommunityPost $post, User $user): bool
    {
        return DB::transaction(function () use ($post, $user) {
            $deleted = CommunityPostSupport::where('community_post_id', $post->id)->where('user_id', $user->id)->delete();
            if ($deleted) {
                $post->decrement('supports_count');
            }

            return (bool) $deleted;
        });
    }
}

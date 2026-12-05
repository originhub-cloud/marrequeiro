<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CommunityPostImage extends Model
{
    protected $fillable = ['community_post_id', 'path', 'kind', 'caption'];

    protected static function booted(): void
    {
        static::deleted(fn (self $img) => Storage::disk(config('voz.public_disk'))->delete($img->path));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }

    public function url(): string
    {
        return Storage::disk(config('voz.public_disk'))->url($this->path);
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'before' => 'Antes',
            'after' => 'Depois',
            default => 'Foto',
        };
    }
}

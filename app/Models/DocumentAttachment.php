<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class DocumentAttachment extends Model
{
    protected $fillable = ['disk', 'path', 'original_name', 'mime_type', 'size', 'kind', 'uploaded_by'];

    protected static function booted(): void
    {
        static::deleted(fn (self $doc) => Storage::disk($doc->disk)->delete($doc->path));
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function humanSize(): string
    {
        return \App\Support\Format::bytes($this->size);
    }
}

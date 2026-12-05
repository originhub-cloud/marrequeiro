<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ComplaintAttachment extends Model
{
    protected $fillable = ['complaint_id', 'disk', 'path', 'original_name', 'mime_type', 'type', 'size', 'checksum', 'is_authorized'];

    protected $casts = ['is_authorized' => 'boolean', 'size' => 'integer'];

    protected static function booted(): void
    {
        // Remove o arquivo físico quando o registro é excluído
        static::deleted(function (self $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function isImage(): bool
    {
        return $this->type === 'image' && ! in_array($this->mime_type, ['image/heic', 'image/heif'], true);
    }

    public function typeLabel(): string
    {
        return config("voz.uploads.types.{$this->type}.label", 'Arquivo');
    }

    public function humanSize(): string
    {
        return \App\Support\Format::bytes($this->size);
    }
}

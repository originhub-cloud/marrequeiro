<?php

namespace App\Models;

use App\Enums\ResponseClassification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RecipientResponse extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'classification' => ResponseClassification::class,
        'received_at' => 'datetime',
        'published_at' => 'datetime',
        'is_public' => 'boolean',
    ];

    public function forwardingBatch(): BelongsTo
    {
        return $this->belongsTo(ForwardingBatch::class)->withTrashed();
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class)->withTrashed();
    }

    public function collectiveDemand(): BelongsTo
    {
        return $this->belongsTo(CollectiveDemand::class)->withTrashed();
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class)->withTrashed();
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by')->withTrashed();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable');
    }
}

<?php

namespace App\Models;

use App\Enums\ForwardingChannel;
use App\Enums\ForwardingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForwardingBatch extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'number'];

    protected $casts = [
        'status' => ForwardingStatus::class,
        'channel' => ForwardingChannel::class,
        'sent_at' => 'datetime',
        'public_accountability_at' => 'datetime',
        'response_due_on' => 'date',
        'no_response_notified_at' => 'datetime',
    ];

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class)->withTrashed();
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function complaints(): BelongsToMany
    {
        return $this->belongsToMany(Complaint::class, 'forwarding_batch_complaints')->withPivot('collective_demand_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ForwardingHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RecipientResponse::class)->latest('received_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** Pode ir para a Prestação de contas: enviado, com relatório finalizado (PDF gerado) e não restrito */
    public function canBePublic(): bool
    {
        return $this->status->wasSent() && $this->sent_at
            && $this->report && ! $this->report->isDraft() && $this->report->file_path && ! $this->report->is_restricted;
    }

    public function scopePublicAccountability($query)
    {
        return $query->whereNotNull('public_accountability_at')->whereNotNull('sent_at')
            ->whereHas('report', fn ($r) => $r->where('status', 'finalized')->whereNotNull('file_path')->where('is_restricted', false));
    }

    public function collectiveDemandIds(): array
    {
        return $this->complaints->pluck('pivot.collective_demand_id')->filter()->unique()->values()->all();
    }
}

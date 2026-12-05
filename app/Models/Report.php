<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $guarded = ['id', 'number'];

    protected $casts = [
        'status' => ReportStatus::class,
        'period_start' => 'date',
        'period_end' => 'date',
        'category_ids' => 'array',
        'stats' => 'array',
        'is_restricted' => 'boolean',
        'finalized_at' => 'datetime',
    ];

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class)->withTrashed();
    }

    public function complaints(): BelongsToMany
    {
        return $this->belongsToMany(Complaint::class, 'report_complaints')->withPivot('include_evidence');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by')->withTrashed();
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by')->withTrashed();
    }

    public function forwardingBatches(): HasMany
    {
        return $this->hasMany(ForwardingBatch::class);
    }

    public function isDraft(): bool
    {
        return $this->status === ReportStatus::Draft;
    }

    public function periodLabel(): string
    {
        return $this->period_start->format('d/m/Y').' a '.$this->period_end->format('d/m/Y');
    }
}

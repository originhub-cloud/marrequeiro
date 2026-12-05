<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintHistory extends Model
{
    protected $fillable = ['complaint_id', 'from_status', 'to_status', 'user_id', 'note', 'is_public'];

    protected $casts = [
        'from_status' => ComplaintStatus::class,
        'to_status' => ComplaintStatus::class,
        'is_public' => 'boolean',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

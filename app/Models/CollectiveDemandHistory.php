<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectiveDemandHistory extends Model
{
    protected $fillable = ['collective_demand_id', 'from_status', 'to_status', 'user_id', 'note'];

    protected $casts = [
        'from_status' => ComplaintStatus::class,
        'to_status' => ComplaintStatus::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

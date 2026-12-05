<?php

namespace App\Models;

use App\Enums\ForwardingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForwardingHistory extends Model
{
    protected $table = 'forwarding_history';

    protected $fillable = ['forwarding_batch_id', 'from_status', 'to_status', 'user_id', 'note'];

    protected $casts = [
        'from_status' => ForwardingStatus::class,
        'to_status' => ForwardingStatus::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

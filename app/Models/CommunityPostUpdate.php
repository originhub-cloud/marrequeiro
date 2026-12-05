<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPostUpdate extends Model
{
    protected $fillable = ['community_post_id', 'user_id', 'status', 'body'];

    protected $casts = ['status' => ComplaintStatus::class];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id');
    }
}

<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CollectiveDemand extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'code'];

    protected $casts = [
        'status' => ComplaintStatus::class,
        'priority' => Priority::class,
        'latitude' => 'float',
        'longitude' => 'float',
        'affected_residents' => 'integer',
        'resolved_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function complaints(): BelongsToMany
    {
        return $this->belongsToMany(Complaint::class, 'collective_demand_complaints')->withPivot('linked_by')->withTimestamps();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CollectiveDemandHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RecipientResponse::class);
    }
}

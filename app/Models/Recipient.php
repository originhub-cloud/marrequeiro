<?php

namespace App\Models;

use App\Enums\RecipientType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Recipient extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'type', 'contact_person', 'email', 'phone', 'address', 'description', 'is_active'];

    protected $casts = [
        'type' => RecipientType::class,
        'is_active' => 'boolean',
    ];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ComplaintCategory::class);
    }

    public function forwardingBatches(): HasMany
    {
        return $this->hasMany(ForwardingBatch::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RecipientResponse::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

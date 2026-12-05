<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\SolutionStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityPost extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'supports_count'];

    protected $casts = [
        'status' => ComplaintStatus::class,
        'solution_stage' => SolutionStage::class,
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'verified_at' => 'datetime',
        'featured_result_at' => 'datetime',
        'solved_on' => 'date',
        'latitude' => 'float',
        'longitude' => 'float',
        'supports_count' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id')->withTrashed();
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function collectiveDemand(): BelongsTo
    {
        return $this->belongsTo(CollectiveDemand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(CommunityPostImage::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(CommunityPostUpdate::class)->latest();
    }

    public function supports(): HasMany
    {
        return $this->hasMany(CommunityPostSupport::class);
    }

    public function solvedBy(): BelongsTo
    {
        return $this->belongsTo(Recipient::class, 'solved_by_recipient_id')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->whereNotNull('published_at');
    }

    public function scopeVerifiedResults($query)
    {
        return $query->published()->where('solution_stage', SolutionStage::Verified->value);
    }

    /** Quantos itens cada seção da página inicial pode destacar (o carrossel mostra 3 por vez) */
    public const HOME_LIMIT = 9;

    /** Demandas em destaque: publicadas, ainda não resolvidas */
    public function scopeOpenDemands($query)
    {
        return $query->published()->where('solution_stage', '!=', SolutionStage::Verified->value);
    }

    /** "Demandas em destaque": só as escolhidas pela equipe, abertas, com os dados dos cards */
    public function scopeFeaturedDemands($query)
    {
        return $query->openDemands()->where('is_featured', true)->with(self::CARD_RELATIONS)
            ->orderByDesc('supports_count')->latest('published_at');
    }

    public function isFeaturedResult(): bool
    {
        return $this->featured_result_at !== null;
    }

    public function isSupportedBy(?User $user): bool
    {
        return $user !== null && $this->supports()->where('user_id', $user->id)->exists();
    }

    public function coverImage(): ?CommunityPostImage
    {
        return $this->images->firstWhere('kind', 'general')
            ?? $this->images->firstWhere('kind', 'after')
            ?? $this->images->first();
    }

    /** Imagem do card: a foto da publicação ou, sem ela, a foto da reclamação de origem (se puder ser pública) */
    public function coverUrl(): ?string
    {
        return $this->coverImage()?->url() ?? $this->complaint?->photoUrl(viaPublishedPost: true);
    }

    /** Relações usadas pelos cards (evita consultas repetidas) */
    public const CARD_RELATIONS = ['category', 'images', 'complaint.category', 'complaint.attachments'];
}

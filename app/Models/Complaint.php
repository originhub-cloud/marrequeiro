<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\ContactPreference;
use App\Enums\Frequency;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id', 'protocol', 'access_key_hash'];

    protected $hidden = ['access_key_hash', 'reporter_name', 'reporter_phone', 'reporter_email', 'ip_hash'];

    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'priority' => Priority::class,
            'frequency' => Frequency::class,
            'contact_preference' => ContactPreference::class,
            'occurred_on' => 'date',
            'is_ongoing' => 'boolean',
            'is_anonymous' => 'boolean',
            'is_sensitive' => 'boolean',
            'tags' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            // Dados pessoais criptografados em repouso (LGPD)
            'reporter_name' => 'encrypted',
            'reporter_phone' => 'encrypted',
            'reporter_email' => 'encrypted',
            'terms_accepted_at' => 'datetime',
            'resolved_at' => 'datetime',
            'archived_at' => 'datetime',
            'mural_approved_at' => 'datetime',
            'personal_data_purged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        // A categoria é opcional: sem ela, as telas exibem "Sem categoria" (modelo padrão, nunca salvo)
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id')->withTrashed()
            ->withDefault(['name' => 'Sem categoria', 'slug' => 'sem-categoria', 'icon' => 'dots', 'color' => '#64748B', 'is_sensitive' => false]);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(ComplaintSubcategory::class, 'complaint_subcategory_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ComplaintHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function publicHistories(): HasMany
    {
        return $this->histories()->where('is_public', true);
    }

    public function internalNotes(): HasMany
    {
        return $this->hasMany(ComplaintInternalNote::class)->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ComplaintAssignment::class)->latest();
    }

    public function collectiveDemands(): BelongsToMany
    {
        return $this->belongsToMany(CollectiveDemand::class, 'collective_demand_complaints')->withTimestamps();
    }

    public function collectiveDemand(): ?CollectiveDemand
    {
        return $this->collectiveDemands->first();
    }

    public function forwardingBatches(): BelongsToMany
    {
        return $this->belongsToMany(ForwardingBatch::class, 'forwarding_batch_complaints');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RecipientResponse::class);
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_complaints')->withPivot('include_evidence');
    }

    /** Endereço sem o número da residência (seguro para relatórios e uso público) */
    public function publicLocation(): string
    {
        return collect([$this->street, $this->region])->filter()->implode(', ');
    }

    public function fullAddress(): string
    {
        $street = $this->street.($this->number ? ', '.$this->number : '');

        return collect([$street, $this->region, $this->zip_code ? 'CEP '.$this->zip_code : null])->filter()->implode(', ');
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Unresolved->value, ComplaintStatus::Archived->value]);
    }

    /** Restringe a reclamações sensíveis quando o usuário não tem a permissão adequada */
    public function scopeVisibleTo($query, User $user)
    {
        if (! $user->hasPermission('complaints.view_sensitive')) {
            $query->where('is_sensitive', false);
        }

        return $query;
    }

    /**
     * Pode aparecer publicamente: nunca assuntos sensíveis nem reclamações com dados pessoais
     * já eliminados. O nome de quem registrou nunca é exibido.
     */
    public function scopePubliclyShareable($query)
    {
        return $query->where('is_sensitive', false)
            ->whereNull('personal_data_purged_at')
            ->where(fn ($q) => $q->whereNull('complaint_category_id')
                ->orWhereHas('category', fn ($c) => $c->where('is_sensitive', false)));
    }

    /** Mural: reclamações ainda não resolvidas, aprovadas pela equipe e que podem ser exibidas */
    public function scopeOnMural($query)
    {
        return $query->open()->publiclyShareable()->whereNotNull('mural_approved_at');
    }

    /** Aguardando a revisão da equipe para entrar no mural */
    public function scopeAwaitingMuralApproval($query)
    {
        return $query->open()->publiclyShareable()->whereNull('mural_approved_at');
    }

    public function isPubliclyShareable(): bool
    {
        return ! $this->is_sensitive && ! $this->personal_data_purged_at && ! $this->category->is_sensitive;
    }

    public function canGoToMural(): bool
    {
        return $this->isPubliclyShareable() && ! in_array($this->status, [ComplaintStatus::Resolved, ComplaintStatus::Unresolved, ComplaintStatus::Archived], true);
    }

    /** Primeira foto da reclamação (o arquivo original fica privado; o site recebe uma cópia sem metadados) */
    public function firstImage(): ?ComplaintAttachment
    {
        return $this->attachments->first(fn ($a) => $a->isImage());
    }

    /**
     * Endereço público da foto. No mural exige a aprovação da equipe; no card de uma publicação
     * ($viaPublishedPost) a própria publicação já foi revisada.
     */
    public function photoUrl(bool $viaPublishedPost = false): ?string
    {
        $allowed = $this->isPubliclyShareable() && ($viaPublishedPost || $this->mural_approved_at);
        $image = $allowed ? $this->firstImage() : null;

        return $image ? route('mural.photo', $image) : null;
    }

    public function hasIdentification(): bool
    {
        return ! $this->is_anonymous && ($this->reporter_name || $this->reporter_email || $this->reporter_phone);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_COLLABORATOR = 'colaborador';
    public const ROLE_RESIDENT = 'morador';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Cache em memória das permissões da requisição atual */
    protected ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === self::ROLE_ADMIN;
    }

    public function isStaff(): bool
    {
        return (bool) $this->role?->is_staff;
    }

    public function hasRole(string $slug): bool
    {
        return $this->role?->slug === $slug;
    }

    public function permissionSlugs(): array
    {
        if ($this->permissionCache === null) {
            $this->permissionCache = $this->role
                ? $this->role->permissions()->pluck('slug')->all()
                : [];
        }

        return $this->permissionCache;
    }

    public function hasPermission(string $slug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->isAdmin() || in_array($slug, $this->permissionSlugs(), true);
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = null;
    }

    /** Equipe ativa (para atribuição de responsáveis e notificações administrativas) */
    public function scopeStaff($query)
    {
        return $query->where('is_active', true)->whereHas('role', fn ($q) => $q->where('is_staff', true));
    }

    public function scopeWithPermission($query, string $permission)
    {
        return $query->where('is_active', true)->whereHas('role', function ($q) use ($permission) {
            $q->where('slug', self::ROLE_ADMIN)
                ->orWhereHas('permissions', fn ($p) => $p->where('slug', $permission));
        });
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'description', 'starts_at', 'ends_at', 'is_published', 'created_by'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function isOpen(): bool
    {
        return $this->is_published
            && $this->starts_at && $this->starts_at->lte(now())
            && $this->ends_at && $this->ends_at->gt(now());
    }

    public function hasStarted(): bool
    {
        return $this->starts_at && $this->starts_at->lte(now());
    }

    public function statusLabel(): string
    {
        if (! $this->hasStarted()) {
            return 'Agendada';
        }

        return $this->isOpen() ? 'Em votação' : 'Encerrada';
    }

    public function voteOf(?User $user): ?PollVote
    {
        return $user ? $this->votes()->where('user_id', $user->id)->first() : null;
    }

    /** @return array<int, array{option: PollOption, votes: int, percent: float}> */
    public function results(): array
    {
        $counts = $this->votes()->selectRaw('poll_option_id, COUNT(*) as total')->groupBy('poll_option_id')->pluck('total', 'poll_option_id');
        $sum = max(1, (int) $counts->sum());

        return $this->options->map(fn (PollOption $o) => [
            'option' => $o,
            'votes' => (int) ($counts[$o->id] ?? 0),
            'percent' => round(((int) ($counts[$o->id] ?? 0)) * 100 / $sum, 1),
        ])->sortByDesc('votes')->values()->all();
    }
}

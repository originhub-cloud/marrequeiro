<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        // Por padrão, usuários criados pela factory são moradores (se os perfis existirem)
        return $this->afterMaking(function (User $user) {
            if (! $user->role_id && ($role = Role::bySlug(User::ROLE_RESIDENT))) {
                $user->role_id = $role->id;
            }
        });
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function role(string $slug): static
    {
        return $this->afterMaking(fn (User $user) => $user->role_id = Role::bySlug($slug)?->id);
    }

    public function admin(): static
    {
        return $this->role(User::ROLE_ADMIN);
    }

    public function collaborator(): static
    {
        return $this->role(User::ROLE_COLLABORATOR);
    }

    public function inactive(): static
    {
        return $this->afterMaking(fn (User $user) => $user->is_active = false);
    }
}

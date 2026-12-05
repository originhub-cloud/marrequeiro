<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Cria o administrador inicial a partir das variáveis de ambiente VOZ_ADMIN_*.
 * Não há senha fixa no código: sem as variáveis, nada é criado.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('voz.admin.email');
        $password = config('voz.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('VOZ_ADMIN_EMAIL/VOZ_ADMIN_PASSWORD não definidos: administrador não criado. Use "php artisan voz:create-admin".');

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Administrador {$email} já existe.");

            return;
        }

        $user = new User(['name' => config('voz.admin.name', 'Administrador'), 'email' => $email, 'password' => $password]);
        $user->role_id = Role::bySlug(User::ROLE_ADMIN)?->id;
        $user->email_verified_at = now();
        $user->save();

        $this->command?->info("Administrador {$email} criado.");
    }
}

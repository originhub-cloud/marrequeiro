<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'voz:create-admin {--name=} {--email=}';

    protected $description = 'Cria (ou promove) um usuário administrador de forma interativa, a senha nunca fica no código';

    public function handle(): int
    {
        $role = Role::bySlug(User::ROLE_ADMIN);
        if (! $role) {
            $this->error('Perfis não encontrados. Execute "php artisan db:seed" primeiro.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?: $this->ask('E-mail do administrador');
        $existing = User::withTrashed()->where('email', $email)->first();

        if ($existing) {
            if (! $this->confirm("O usuário {$email} já existe. Promover a administrador e reativar?", true)) {
                return self::SUCCESS;
            }
            $existing->restore();
            $existing->role_id = $role->id;
            $existing->is_active = true;
            $existing->save();
            $this->info("{$email} agora é administrador.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: $this->ask('Nome', 'Administrador');
        $password = $this->secret('Senha (mín. 8 caracteres, letras e números)');
        $confirm = $this->secret('Confirme a senha');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['name' => ['required', 'max:255'], 'email' => ['required', 'email', 'max:255'], 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role_id = $role->id;
        $user->email_verified_at = now();
        $user->save();
        $this->info("Administrador {$email} criado.");

        return self::SUCCESS;
    }
}

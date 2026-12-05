<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Mostra o endereço secreto do login, ou gera um novo caminho aleatório. */
class LoginUrlCommand extends Command
{
    protected $signature = 'voz:login-url {--generate : Gera um novo caminho aleatório para colocar em VOZ_AUTH_PATH}';

    protected $description = 'Exibe o endereço secreto da tela de login';

    public function handle(): int
    {
        if ($this->option('generate')) {
            $path = 'acesso-'.Str::lower(Str::random(16));
            $this->line("Adicione ao .env:  VOZ_AUTH_PATH={$path}");
            $this->line('Depois rode: php artisan config:clear (ou config:cache em produção).');

            return self::SUCCESS;
        }

        $this->line('Login: '.route('login'));

        return self::SUCCESS;
    }
}

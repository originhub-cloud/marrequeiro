<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Schedule;

/*
| Agendamentos — requer o cron do Laravel no servidor:
| * * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
*/

// Relatório semanal: dia e horário definidos em Configurações (gera apenas RASCUNHO)
Schedule::command('voz:weekly-report')
    ->everyMinute()
    ->when(function () {
        if (! Setting::get('weekly_report_enabled', true)) {
            return false;
        }
        $day = (int) Setting::get('weekly_report_day', 1);
        $time = (string) Setting::get('weekly_report_time', '07:00');

        return now()->dayOfWeekIso === $day && now()->format('H:i') === $time;
    })
    ->withoutOverlapping()
    ->name('voz-weekly-report');

// Alerta de encaminhamentos sem resposta após o prazo
Schedule::command('voz:check-forwardings')->dailyAt('08:00')->withoutOverlapping();

// LGPD: retenção de dados pessoais
Schedule::command('voz:apply-retention')->dailyAt('03:30')->withoutOverlapping();

// Limpeza de notificações lidas antigas e jobs com falha
Schedule::command('queue:prune-failed --hours=720')->weekly();
Schedule::command('auth:clear-resets')->daily();

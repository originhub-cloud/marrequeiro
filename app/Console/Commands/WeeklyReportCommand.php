<?php

namespace App\Console\Commands;

use App\Jobs\GenerateWeeklyReport;
use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Console\Command;

class WeeklyReportCommand extends Command
{
    protected $signature = 'voz:weekly-report
        {--force : Gera mesmo que a geração automática esteja desativada nas configurações}
        {--from= : Data inicial (AAAA-MM-DD). Padrão: segunda-feira da semana anterior}
        {--to= : Data final (AAAA-MM-DD)}';

    protected $description = 'Gera o rascunho do relatório semanal de demandas (não envia nada a terceiros)';

    public function handle(): int
    {
        if (! $this->option('force') && ! Setting::get('weekly_report_enabled', true)) {
            $this->warn('Geração automática desativada nas configurações. Use --force para gerar assim mesmo.');

            return self::SUCCESS;
        }

        $report = (new GenerateWeeklyReport($this->option('from'), $this->option('to')))->handle(app(ReportService::class));

        if ($report) {
            $this->info("Rascunho {$report->number} gerado ({$report->periodLabel()}): ".($report->stats['total'] ?? 0).' reclamação(ões).');
        } else {
            $this->info('Já existe um relatório semanal para este período. Nada foi gerado.');
        }

        return self::SUCCESS;
    }
}

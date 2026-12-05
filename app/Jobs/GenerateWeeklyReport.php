<?php

namespace App\Jobs;

use App\Models\Report;
use App\Notifications\StaffNotification;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Gera o RASCUNHO do relatório semanal (semana anterior, segunda a domingo).
 * Não finaliza nem envia: a equipe revisa, ajusta e finaliza manualmente.
 */
class GenerateWeeklyReport implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public ?string $periodStart = null, public ?string $periodEnd = null) {}

    public function uniqueId(): string
    {
        return 'weekly-report-'.($this->periodStart ?? 'auto');
    }

    public function handle(ReportService $reports): ?Report
    {
        [$start, $end] = $this->periodStart
            ? [Carbon::parse($this->periodStart), Carbon::parse($this->periodEnd ?? $this->periodStart)->addDays($this->periodEnd ? 0 : 6)]
            : ReportService::previousWeek();

        // Evita duplicar o relatório semanal do mesmo período
        $existing = Report::where('type', 'weekly')
            ->whereDate('period_start', $start->toDateString())
            ->whereDate('period_end', $end->toDateString())
            ->whereNull('recipient_id')
            ->first();
        if ($existing) {
            return null;
        }

        $report = $reports->createDraft([
            'type' => 'weekly',
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
        ]);

        AuditLogger::log('report.weekly_generated', $report, "Rascunho do relatório semanal {$report->number} gerado automaticamente");

        NotificationService::staff('reports.manage', new StaffNotification(
            StaffNotification::WEEKLY_REPORT,
            'Relatório semanal pronto para revisão',
            "O rascunho {$report->number} ({$report->periodLabel()}) com ".($report->stats['total'] ?? 0).' reclamação(ões) aguarda revisão. Nada foi enviado.',
            route('admin.reports.show', $report),
        ));

        return $report;
    }
}

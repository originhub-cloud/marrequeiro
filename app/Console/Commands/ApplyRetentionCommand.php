<?php

namespace App\Console\Commands;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Setting;
use App\Services\ComplaintService;
use Illuminate\Console\Command;

/**
 * LGPD: remove os dados de identificação de reclamações encerradas há mais tempo
 * que o prazo de retenção configurado. O conteúdo do problema é preservado (histórico público).
 */
class ApplyRetentionCommand extends Command
{
    protected $signature = 'voz:apply-retention {--dry-run : Apenas mostra quantas reclamações seriam afetadas}';

    protected $description = 'Remove dados pessoais de reclamações encerradas após o prazo de retenção (LGPD)';

    public function handle(ComplaintService $service): int
    {
        $months = max(6, (int) Setting::get('retention_months', 24));
        $limit = now()->subMonths($months);

        $query = Complaint::query()
            ->whereNull('personal_data_purged_at')
            ->whereIn('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Archived->value])
            ->where('updated_at', '<', $limit)
            ->where(fn ($q) => $q->whereNotNull('reporter_name')->orWhereNotNull('reporter_phone')->orWhereNotNull('reporter_email')->orWhereNotNull('ip_hash'));

        $count = (clone $query)->count();
        if ($this->option('dry-run')) {
            $this->info("{$count} reclamação(ões) seriam anonimizadas (retenção: {$months} meses).");

            return self::SUCCESS;
        }

        $query->chunkById(100, function ($complaints) use ($service) {
            foreach ($complaints as $complaint) {
                $service->purgePersonalData($complaint);
            }
        });

        $this->info("{$count} reclamação(ões) anonimizadas (retenção: {$months} meses).");

        return self::SUCCESS;
    }
}

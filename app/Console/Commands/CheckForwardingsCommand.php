<?php

namespace App\Console\Commands;

use App\Enums\ForwardingStatus;
use App\Models\ForwardingBatch;
use App\Notifications\StaffNotification;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckForwardingsCommand extends Command
{
    protected $signature = 'voz:check-forwardings';

    protected $description = 'Alerta a equipe sobre encaminhamentos enviados cujo prazo de resposta venceu';

    public function handle(): int
    {
        $overdue = ForwardingBatch::with('recipient')
            ->whereIn('status', [ForwardingStatus::Sent->value, ForwardingStatus::ReceiptConfirmed->value])
            ->whereNotNull('response_due_on')
            ->whereDate('response_due_on', '<', now()->toDateString())
            ->whereNull('no_response_notified_at')
            ->get();

        foreach ($overdue as $batch) {
            NotificationService::staff('forwardings.manage', new StaffNotification(
                StaffNotification::NO_RESPONSE,
                'Encaminhamento sem resposta',
                "{$batch->number} enviado a {$batch->recipient->name} está sem resposta desde o prazo de {$batch->response_due_on->format('d/m/Y')}.",
                route('admin.forwardings.show', $batch),
            ));
            $batch->forceFill(['no_response_notified_at' => now()])->save();
        }

        $this->info($overdue->count().' alerta(s) gerado(s).');

        return self::SUCCESS;
    }
}

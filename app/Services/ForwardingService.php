<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\ForwardingChannel;
use App\Enums\ForwardingStatus;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Models\ForwardingBatch;
use App\Models\Report;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ForwardingService
{
    public function __construct(protected ComplaintService $complaints) {}

    /**
     * Cria um encaminhamento em "Preparando". Gerar um PDF NÃO marca nada como enviado:
     * o envio é sempre confirmado manualmente pela equipe.
     *
     * @param  int[]  $complaintIds
     * @param  int[]  $demandIds
     */
    public function create(array $data, array $complaintIds = [], array $demandIds = []): ForwardingBatch
    {
        return DB::transaction(function () use ($data, $complaintIds, $demandIds) {
            $batch = new ForwardingBatch([
                'recipient_id' => $data['recipient_id'],
                'report_id' => $data['report_id'] ?? null,
                'subject' => $data['subject'],
                'notes' => $data['notes'] ?? null,
                'channel' => $data['channel'] ?? null,
                'response_due_on' => $data['response_due_on'] ?? null,
                'status' => ForwardingStatus::Preparing,
                'created_by' => Auth::id(),
            ]);
            $batch->number = CodeGenerator::sequential('forwarding_batches', 'number', 'ENC');
            $batch->save();

            $this->syncItems($batch, $complaintIds, $demandIds);

            $batch->histories()->create([
                'from_status' => null,
                'to_status' => ForwardingStatus::Preparing,
                'user_id' => Auth::id(),
                'note' => 'Encaminhamento criado.',
            ]);

            AuditLogger::log('forwarding.create', $batch, "Encaminhamento {$batch->number} criado");

            return $batch;
        });
    }

    /**
     * Um encaminhamento por destinatário (cada um tem envio, comprovante e resposta próprios).
     *
     * @param  int[]  $recipientIds
     * @return \Illuminate\Support\Collection<int, ForwardingBatch>
     */
    public function createForRecipients(array $data, array $recipientIds, array $complaintIds = [], array $demandIds = []): \Illuminate\Support\Collection
    {
        return DB::transaction(fn () => collect(array_values(array_unique(array_map('intval', $recipientIds))))
            ->map(fn ($id) => $this->create(['recipient_id' => $id] + $data, $complaintIds, $demandIds)));
    }

    /** @param int[] $recipientIds */
    public function createFromReport(Report $report, array $recipientIds): \Illuminate\Support\Collection
    {
        return $this->createForRecipients([
            'report_id' => $report->id,
            'subject' => $report->title,
            'response_due_on' => now()->addDays((int) \App\Models\Setting::get('forwarding_response_days', 15))->toDateString(),
        ], $recipientIds, $report->complaints()->pluck('complaints.id')->all());
    }

    /** @param int[] $complaintIds @param int[] $demandIds */
    public function syncItems(ForwardingBatch $batch, array $complaintIds, array $demandIds): void
    {
        $rows = [];
        foreach (Complaint::whereIn('id', $complaintIds)->pluck('id') as $id) {
            $rows[$id] = ['collective_demand_id' => null];
        }
        foreach (CollectiveDemand::whereIn('id', $demandIds)->with('complaints:id')->get() as $demand) {
            foreach ($demand->complaints as $c) {
                $rows[$c->id] = ['collective_demand_id' => $demand->id];
            }
        }
        $batch->complaints()->syncWithoutDetaching($rows);
    }

    /** @param UploadedFile[] $receipts */
    public function changeStatus(ForwardingBatch $batch, ForwardingStatus $to, array $data = [], array $receipts = []): void
    {
        $from = $batch->status;

        DB::transaction(function () use ($batch, $from, $to, $data, $receipts) {
            if ($to === ForwardingStatus::Sent && ! $from->wasSent()) {
                $batch->sent_at = $data['sent_at'] ?? now();
                $batch->sent_by = Auth::id();
                $batch->channel = isset($data['channel']) ? ForwardingChannel::from($data['channel']) : $batch->channel;
                $batch->external_protocol = $data['external_protocol'] ?? $batch->external_protocol;
                $batch->response_due_on ??= now()->addDays((int) \App\Models\Setting::get('forwarding_response_days', 15));
            }
            $batch->status = $to;
            $batch->save();

            foreach ($receipts as $file) {
                $batch->documents()->create(UploadService::storeAdminDocument($file, "forwardings/{$batch->id}") + [
                    'kind' => 'receipt',
                    'uploaded_by' => Auth::id(),
                ]);
            }

            $batch->histories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => Auth::id(),
                'note' => $data['note'] ?? null,
            ]);

            // Ao confirmar o envio, as reclamações vinculadas passam a "Encaminhada"
            if ($to === ForwardingStatus::Sent && ! $from->wasSent()) {
                $recipient = $batch->recipient->name;
                foreach ($batch->complaints as $complaint) {
                    if (in_array($complaint->status, [ComplaintStatus::Received, ComplaintStatus::InAnalysis, ComplaintStatus::Organizing, ComplaintStatus::AwaitingForwarding], true)) {
                        $this->complaints->changeStatus($complaint, ComplaintStatus::Forwarded, "Demanda encaminhada a: {$recipient}.");
                    }
                }
            }

            // Recebimento confirmado pelo destinatário: passa a "Aguardando resposta"
            if ($to === ForwardingStatus::ReceiptConfirmed) {
                foreach ($batch->complaints as $complaint) {
                    if ($complaint->fresh()->status === ComplaintStatus::Forwarded) {
                        $this->complaints->changeStatus($complaint->fresh(), ComplaintStatus::AwaitingResponse, "Recebimento confirmado por: {$batch->recipient->name}.");
                    }
                }
            }
        });

        AuditLogger::log('forwarding.status', $batch, "Encaminhamento {$batch->number}: {$from->label()} → {$to->label()}");
    }
}

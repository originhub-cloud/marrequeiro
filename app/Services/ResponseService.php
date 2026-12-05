<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\ForwardingStatus;
use App\Enums\ResponseClassification;
use App\Models\Complaint;
use App\Models\RecipientResponse;
use App\Notifications\StaffNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResponseService
{
    public function __construct(protected ComplaintService $complaints, protected ForwardingService $forwardings) {}

    /** @param UploadedFile[] $files */
    public function register(array $data, array $files = []): RecipientResponse
    {
        $response = DB::transaction(function () use ($data, $files) {
            $response = RecipientResponse::create([
                'forwarding_batch_id' => $data['forwarding_batch_id'] ?? null,
                'recipient_id' => $data['recipient_id'],
                'collective_demand_id' => $data['collective_demand_id'] ?? null,
                'complaint_id' => $data['complaint_id'] ?? null,
                'received_at' => $data['received_at'],
                'content' => $data['content'],
                'classification' => $data['classification'],
                'registered_by' => Auth::id(),
            ]);

            foreach ($files as $file) {
                $response->documents()->create(UploadService::storeAdminDocument($file, "responses/{$response->id}") + [
                    'kind' => 'document',
                    'uploaded_by' => Auth::id(),
                ]);
            }

            $batch = $response->forwardingBatch;
            if ($batch && in_array($batch->status, [ForwardingStatus::Sent, ForwardingStatus::ReceiptConfirmed, ForwardingStatus::NoResponse], true)) {
                $this->forwardings->changeStatus($batch, ForwardingStatus::Answered, ['note' => 'Resposta registrada na Central de Respostas.']);
            }

            // Reclamações afetadas passam a "Em resolução" quando a resposta indica andamento/atendimento.
            // Atenção: "Atendida" segundo o órgão NÃO marca como resolvida, a solução precisa ser verificada pela equipe.
            if (in_array($response->classification, [ResponseClassification::InProgress, ResponseClassification::Fulfilled, ResponseClassification::Partial], true)) {
                foreach ($this->affectedComplaints($response) as $complaint) {
                    if (in_array($complaint->status, [ComplaintStatus::Forwarded, ComplaintStatus::AwaitingResponse], true)) {
                        $this->complaints->changeStatus($complaint, ComplaintStatus::InResolution, 'O órgão responsável informou providências. Aguardando verificação da solução.', true);
                    }
                }
            }

            AuditLogger::log('response.register', $response, 'Resposta registrada: '.$response->recipient->name);

            return $response;
        });

        NotificationService::staff('responses.manage', new StaffNotification(
            StaffNotification::NEW_RESPONSE,
            'Nova resposta registrada',
            "{$response->recipient->name}: {$response->classification->label()}",
            route('admin.responses.show', $response),
        ));

        return $response;
    }

    /** Publica no histórico público um texto revisado (sem dados sensíveis) */
    public function publish(RecipientResponse $response, string $publicSummary): void
    {
        DB::transaction(function () use ($response, $publicSummary) {
            $response->update([
                'is_public' => true,
                'public_summary' => $publicSummary,
                'published_at' => now(),
            ]);

            foreach ($this->affectedComplaints($response) as $complaint) {
                $complaint->histories()->create([
                    'from_status' => $complaint->status,
                    'to_status' => $complaint->status,
                    'user_id' => Auth::id(),
                    'note' => "Resposta de {$response->recipient->name} ({$response->classification->label()}): {$publicSummary}",
                    'is_public' => true,
                ]);
                NotificationService::responsePublished($complaint);
            }

            foreach ($response->collectiveDemand?->communityPosts ?? [] as $post) {
                $post->updates()->create([
                    'user_id' => Auth::id(),
                    'body' => "Resposta de {$response->recipient->name}: {$publicSummary}",
                ]);
            }
        });

        AuditLogger::log('response.publish', $response, 'Resposta publicada no histórico público');
    }

    public function unpublish(RecipientResponse $response): void
    {
        $response->update(['is_public' => false, 'published_at' => null]);
        AuditLogger::log('response.unpublish', $response, 'Resposta removida da exibição pública');
    }

    /** @return \Illuminate\Support\Collection<int, Complaint> */
    public function affectedComplaints(RecipientResponse $response)
    {
        if ($response->complaint_id) {
            return Complaint::whereKey($response->complaint_id)->get();
        }
        if ($response->collective_demand_id) {
            return $response->collectiveDemand->complaints()->get();
        }
        if ($response->forwarding_batch_id) {
            return $response->forwardingBatch->complaints()->get();
        }

        return collect();
    }
}

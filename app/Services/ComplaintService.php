<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ComplaintService
{
    /**
     * Registra uma reclamação com anexos, protocolo, chave de acesso e histórico inicial.
     *
     * @param  array<string,mixed>  $data  dados validados
     * @param  UploadedFile[]  $files
     * @return array{complaint: Complaint}
     */
    public function create(array $data, array $files, ?User $user, ?string $ip = null): array
    {
        // Classifica/valida todos os arquivos antes de gravar qualquer coisa
        $classified = array_map(fn (UploadedFile $f) => [$f, UploadService::classify($f)], $files);

        // Categoria (assunto) é opcional
        $category = ! empty($data['complaint_category_id']) ? ComplaintCategory::findOrFail($data['complaint_category_id']) : null;
        // Coluna legada: o acompanhamento agora é só pelo protocolo; guarda um segredo aleatório nunca exibido
        $accessKey = CodeGenerator::accessKey();
        $stored = [];

        try {
            $complaint = DB::transaction(function () use ($data, $classified, $category, $user, $ip, $accessKey, &$stored) {
                $anonymous = (bool) ($data['is_anonymous'] ?? false);

                $complaint = new Complaint([
                    'user_id' => $anonymous ? null : $user?->id,
                    'complaint_category_id' => $category?->id,
                    'complaint_subcategory_id' => $data['complaint_subcategory_id'] ?? null,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'occurred_on' => $data['occurred_on'] ?? null,
                    'is_ongoing' => (bool) ($data['is_ongoing'] ?? true),
                    'frequency' => $data['frequency'],
                    // Localização não é mais pedida no formulário público (campos mantidos para uso da equipe)
                    'street' => $data['street'] ?? null,
                    'number' => $data['number'] ?? null,
                    'region' => $data['region'] ?? null,
                    'reference_point' => $data['reference_point'] ?? null,
                    'zip_code' => $data['zip_code'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'is_anonymous' => $anonymous,
                    'reporter_name' => $anonymous ? null : ($data['reporter_name'] ?? null),
                    'reporter_phone' => $anonymous ? null : ($data['reporter_phone'] ?? null),
                    'reporter_email' => $anonymous ? null : ($data['reporter_email'] ?? null),
                    'contact_preference' => $anonymous ? 'none' : ($data['contact_preference'] ?? 'none'),
                    'status' => ComplaintStatus::Received,
                    'priority' => Priority::Normal,
                    'is_sensitive' => (bool) $category?->is_sensitive || (bool) ($data['involves_risk'] ?? false),
                    'terms_accepted_at' => now(),
                    'ip_hash' => $ip ? hash_hmac('sha256', $ip, config('app.key')) : null,
                ]);
                $complaint->access_key_hash = Hash::make($accessKey);
                // Protocolo sequencial do dia: em envios simultâneos, tenta o próximo número
                for ($attempt = 1; ; $attempt++) {
                    $complaint->protocol = CodeGenerator::protocol();
                    try {
                        $complaint->save();
                        break;
                    } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                        if ($attempt >= 5) {
                            throw $e;
                        }
                    }
                }

                foreach ($classified as [$file, $info]) {
                    $path = UploadService::storePrivate($file, "complaints/{$complaint->id}", $info['ext']);
                    $stored[] = $path;
                    $complaint->attachments()->create([
                        'disk' => config('voz.private_disk'),
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'mime_type' => $info['mime'],
                        'type' => $info['type'],
                        'size' => $file->getSize(),
                        'checksum' => hash_file('sha256', $file->getRealPath()),
                    ]);
                }

                $complaint->histories()->create([
                    'from_status' => null,
                    'to_status' => ComplaintStatus::Received,
                    'user_id' => null,
                    'note' => 'Reclamação registrada pelo morador.',
                    'is_public' => true,
                ]);

                return $complaint;
            });
        } catch (\Throwable $e) {
            // Transação desfeita: remove arquivos já gravados
            foreach ($stored as $path) {
                Storage::disk(config('voz.private_disk'))->delete($path);
            }
            throw $e;
        }

        NotificationService::complaintReceived($complaint->load('category'));

        return ['complaint' => $complaint];
    }

    public function changeStatus(Complaint $complaint, ComplaintStatus $to, ?string $note = null, bool $public = true, bool $notify = true): bool
    {
        $from = $complaint->status;
        if ($from === $to && ! $note) {
            return false;
        }

        DB::transaction(function () use ($complaint, $from, $to, $note, $public) {
            $complaint->status = $to;
            if ($to === ComplaintStatus::Resolved) {
                $complaint->resolved_at ??= now();
            }
            if ($to === ComplaintStatus::Archived) {
                $complaint->archived_at = now();
            } elseif ($from === ComplaintStatus::Archived) {
                $complaint->archived_at = null;
            }
            $complaint->save();

            $complaint->histories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => Auth::id(),
                'note' => $note,
                'is_public' => $public,
            ]);

            AuditLogger::log('complaint.status', $complaint, "Status de {$complaint->protocol}: {$from->label()} → {$to->label()}", ['status' => $from], ['status' => $to]);
        });

        if ($notify && $from !== $to) {
            NotificationService::statusChanged($complaint, $to);
        }

        return true;
    }

    public function setPriority(Complaint $complaint, Priority $priority): void
    {
        $old = $complaint->priority;
        if ($old === $priority) {
            return;
        }
        $complaint->update(['priority' => $priority]);
        AuditLogger::log('complaint.priority', $complaint, "Prioridade de {$complaint->protocol}: {$old->label()} → {$priority->label()}", ['priority' => $old], ['priority' => $priority]);

        if ($priority === Priority::Urgent) {
            NotificationService::urgent($complaint);
        }
    }

    public function assign(Complaint $complaint, ?User $assignee, ?string $note = null): void
    {
        DB::transaction(function () use ($complaint, $assignee, $note) {
            $old = $complaint->assigned_to;
            $complaint->update(['assigned_to' => $assignee?->id]);
            $complaint->assignments()->create([
                'assigned_to' => $assignee?->id,
                'assigned_by' => Auth::id(),
                'note' => $note,
            ]);
            AuditLogger::log('complaint.assign', $complaint, "Responsável de {$complaint->protocol}: ".($assignee?->name ?? 'nenhum'), ['assigned_to' => $old], ['assigned_to' => $assignee?->id]);
        });
    }

    public function addNote(Complaint $complaint, string $body): void
    {
        $complaint->internalNotes()->create(['user_id' => Auth::id(), 'body' => $body]);
        AuditLogger::log('complaint.note', $complaint, "Observação interna adicionada em {$complaint->protocol}");
    }

    /** @param string[] $tags */
    public function setTags(Complaint $complaint, array $tags): void
    {
        $tags = collect($tags)->map(fn ($t) => mb_strtolower(trim((string) $t)))->filter()->unique()->take(15)->values()->all();
        $complaint->update(['tags' => $tags ?: null]);
        AuditLogger::log('complaint.tags', $complaint, "Etiquetas de {$complaint->protocol} atualizadas", [], ['tags' => implode(', ', $tags)]);
    }

    /**
     * Exclui a reclamação: apaga os arquivos de evidência e os dados pessoais e remove o registro
     * (exclusão lógica, para manter a numeração dos protocolos e a integridade de relatórios já emitidos).
     */
    public function delete(Complaint $complaint): void
    {
        $protocol = $complaint->protocol;
        DB::transaction(function () use ($complaint) {
            foreach ($complaint->attachments as $attachment) {
                Storage::disk($attachment->disk)->delete($attachment->path);
                Storage::disk(config('voz.private_disk'))->delete("mural-cache/{$attachment->id}.jpg");
                $attachment->delete();
            }
            $complaint->forceFill([
                'reporter_name' => null,
                'reporter_phone' => null,
                'reporter_email' => null,
                'ip_hash' => null,
                'contact_preference' => 'none',
                'personal_data_purged_at' => now(),
            ])->save();
            $complaint->delete();
        });
        AuditLogger::log('complaint.delete', $complaint, "Reclamação {$protocol} excluída");
    }

    /** LGPD: remove dados pessoais mantendo o registro estatístico */
    public function purgePersonalData(Complaint $complaint): void
    {
        $complaint->forceFill([
            'reporter_name' => null,
            'reporter_phone' => null,
            'reporter_email' => null,
            'ip_hash' => null,
            'contact_preference' => 'none',
            'personal_data_purged_at' => now(),
        ])->save();
        AuditLogger::log('complaint.purge_personal_data', $complaint, "Dados pessoais removidos de {$complaint->protocol}");
    }
}

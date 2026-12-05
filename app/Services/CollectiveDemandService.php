<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectiveDemandService
{
    public function __construct(protected ComplaintService $complaints) {}

    /**
     * Cria uma demanda coletiva e vincula reclamações. As reclamações originais são preservadas:
     * cada morador continua acompanhando o próprio protocolo.
     *
     * @param  int[]  $complaintIds
     */
    public function create(array $data, array $complaintIds = []): CollectiveDemand
    {
        return DB::transaction(function () use ($data, $complaintIds) {
            $demand = new CollectiveDemand($data);
            $demand->code = CodeGenerator::sequential('collective_demands', 'code', 'DC');
            $demand->created_by = Auth::id();
            $demand->status ??= ComplaintStatus::Organizing;
            $demand->save();

            $demand->histories()->create([
                'from_status' => null,
                'to_status' => $demand->status,
                'user_id' => Auth::id(),
                'note' => 'Demanda coletiva criada.',
            ]);

            if ($complaintIds) {
                $this->attach($demand, $complaintIds);
            }

            AuditLogger::log('demand.create', $demand, "Demanda coletiva {$demand->code} criada");

            return $demand;
        });
    }

    /** @param int[] $complaintIds */
    public function attach(CollectiveDemand $demand, array $complaintIds): int
    {
        $complaints = Complaint::whereIn('id', $complaintIds)->with('collectiveDemands')->get();
        $conflicts = $complaints->filter(fn (Complaint $c) => $c->collectiveDemands->isNotEmpty() && $c->collectiveDemands->first()->id !== $demand->id);
        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                'complaint_ids' => 'Já vinculadas a outra demanda coletiva: '.$conflicts->pluck('protocol')->implode(', ').'. Desvincule-as antes.',
            ]);
        }

        $count = 0;
        DB::transaction(function () use ($demand, $complaints, &$count) {
            foreach ($complaints as $complaint) {
                if ($complaint->collectiveDemands->isNotEmpty()) {
                    continue;
                }
                $demand->complaints()->attach($complaint->id, ['linked_by' => Auth::id()]);
                $count++;

                $complaint->histories()->create([
                    'from_status' => $complaint->status,
                    'to_status' => $complaint->status,
                    'user_id' => Auth::id(),
                    'note' => 'Sua reclamação foi agrupada a uma demanda coletiva com outros relatos sobre o mesmo problema.',
                    'is_public' => true,
                ]);
            }
            $this->refreshAffected($demand);
        });

        AuditLogger::log('demand.attach', $demand, "{$count} reclamação(ões) vinculada(s) a {$demand->code}");

        return $count;
    }

    public function detach(CollectiveDemand $demand, Complaint $complaint): void
    {
        DB::transaction(function () use ($demand, $complaint) {
            $demand->complaints()->detach($complaint->id);
            $this->refreshAffected($demand);
        });
        AuditLogger::log('demand.detach', $demand, "{$complaint->protocol} desvinculada de {$demand->code}");
    }

    /** Moradores afetados = reclamações distintas (identificadas por conta ou anônimas), nunca menor que o informado manualmente */
    public function refreshAffected(CollectiveDemand $demand): void
    {
        $count = $demand->complaints()->count();
        if ($demand->affected_residents < $count) {
            $demand->update(['affected_residents' => $count]);
        }
    }

    public function changeStatus(CollectiveDemand $demand, ComplaintStatus $to, ?string $note, bool $cascade): int
    {
        $from = $demand->status;
        $affected = 0;

        DB::transaction(function () use ($demand, $from, $to, $note, $cascade, &$affected) {
            $demand->status = $to;
            if ($to === ComplaintStatus::Resolved) {
                $demand->resolved_at ??= now();
            }
            $demand->save();
            $demand->histories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => Auth::id(),
                'note' => $note,
            ]);

            if ($cascade) {
                foreach ($demand->complaints as $complaint) {
                    if ($complaint->status !== $to && $complaint->status !== ComplaintStatus::Archived) {
                        $this->complaints->changeStatus($complaint, $to, $note ?: "Atualização da demanda coletiva {$demand->code}.");
                        $affected++;
                    }
                }
            }
        });

        AuditLogger::log('demand.status', $demand, "Status de {$demand->code}: {$from->label()} → {$to->label()}".($cascade ? " (aplicado a {$affected} reclamações)" : ''));

        return $affected;
    }
}

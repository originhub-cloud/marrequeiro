<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\ComplaintCategory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CollectiveDemandService;
use App\Services\ComplaintService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function __construct(protected ComplaintService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'categoria' => ['nullable', 'integer'],
            'prioridade' => ['nullable', Rule::enum(Priority::class)],
            'regiao' => ['nullable', 'string', 'max:120'],
            'responsavel' => ['nullable'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date'],
            'sensivel' => ['nullable', 'in:0,1'],
            'sem_demanda' => ['nullable', 'in:1'],
            'mural' => ['nullable', 'in:pendente'],
            'ordem' => ['nullable', 'in:created_at,priority,status,protocol,title,region'],
            'dir' => ['nullable', 'in:asc,desc'],
        ]);

        $sort = $f['ordem'] ?? 'created_at';
        $dir = $f['dir'] ?? 'desc';

        $query = Complaint::query()->visibleTo($user)->with(['category', 'assignee', 'collectiveDemands:id,code'])
            ->when($f['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->where('protocol', 'like', '%'.mb_strtoupper($term).'%')
                    ->orWhere('protocol', \App\Services\CodeGenerator::normalizeProtocol($term))
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('street', 'like', "%{$term}%")
                    ->orWhere('region', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%"));
            })
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['categoria'] ?? null, fn ($q, $v) => $q->where('complaint_category_id', $v))
            ->when($f['prioridade'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($f['regiao'] ?? null, fn ($q, $v) => $q->where('region', $v))
            ->when(($f['responsavel'] ?? null) === 'eu', fn ($q) => $q->where('assigned_to', $user->id))
            ->when(($f['responsavel'] ?? null) === 'nenhum', fn ($q) => $q->whereNull('assigned_to'))
            ->when(is_numeric($f['responsavel'] ?? null), fn ($q) => $q->where('assigned_to', (int) $f['responsavel']))
            ->when($f['de'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['ate'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when(isset($f['sensivel']), fn ($q) => $q->where('is_sensitive', (bool) $f['sensivel']))
            ->when($f['sem_demanda'] ?? null, fn ($q) => $q->doesntHave('collectiveDemands'))
            ->when(($f['mural'] ?? null) === 'pendente', fn ($q) => $q->awaitingMuralApproval());

        if ($sort === 'priority') {
            $query->orderByRaw("CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END ".$dir)->latest();
        } else {
            $query->orderBy($sort, $dir);
        }

        return view('admin.complaints.index', [
            'complaints' => $query->paginate(20)->withQueryString(),
            'filters' => $f,
            'sort' => $sort,
            'dir' => $dir,
            'categories' => ComplaintCategory::ordered()->get(),
            'regions' => Complaint::query()->whereNotNull('region')->where('region', '!=', '')->distinct()->orderBy('region')->pluck('region'),
            'staff' => User::staff()->orderBy('name')->get(),
            'demands' => CollectiveDemand::whereNotIn('status', ['resolved', 'archived'])->latest()->get(['id', 'code', 'title']),
        ]);
    }

    public function show(Request $request, Complaint $complaint)
    {
        $this->authorize('view', $complaint);

        $complaint->load(['category', 'attachments', 'communityPosts']);

        $canSeePersonal = $request->user()->can('viewPersonalData', $complaint);
        if ($canSeePersonal && $complaint->hasIdentification()) {
            AuditLogger::log('complaint.view_personal_data', $complaint, "Identificação do reclamante visualizada ({$complaint->protocol})");
        }

        return view('admin.complaints.show', [
            'complaint' => $complaint,
            'canSeePersonal' => $canSeePersonal,
        ]);
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $this->authorize('updateStatus', $complaint);
        $data = $request->validate([
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $changed = $this->service->changeStatus($complaint, ComplaintStatus::from($data['status']), $data['note'] ?? null, $request->boolean('is_public', true));

        return back()->with($changed ? 'success' : 'info', $changed ? 'Status atualizado e registrado no histórico.' : 'Nenhuma alteração realizada.');
    }

    public function updatePriority(Request $request, Complaint $complaint)
    {
        $this->authorize('updateStatus', $complaint);
        $data = $request->validate(['priority' => ['required', Rule::enum(Priority::class)]]);
        $this->service->setPriority($complaint, Priority::from($data['priority']));

        return back()->with('success', 'Prioridade atualizada.');
    }

    public function assign(Request $request, Complaint $complaint)
    {
        $this->authorize('assign', $complaint);
        $data = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $assignee = isset($data['assigned_to']) ? User::staff()->find($data['assigned_to']) : null;
        if (isset($data['assigned_to']) && ! $assignee) {
            return back()->withErrors(['assigned_to' => 'Selecione um membro ativo da equipe.']);
        }
        $this->service->assign($complaint, $assignee, $data['note'] ?? null);

        return back()->with('success', $assignee ? "Responsável definido: {$assignee->name}." : 'Responsável removido.');
    }

    public function addNote(Request $request, Complaint $complaint)
    {
        $this->authorize('annotate', $complaint);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'observação']);
        $this->service->addNote($complaint, $data['body']);

        return back()->with('success', 'Observação interna registrada.');
    }

    public function updateTags(Request $request, Complaint $complaint)
    {
        $this->authorize('annotate', $complaint);
        $data = $request->validate(['tags' => ['nullable', 'string', 'max:500']]);
        $this->service->setTags($complaint, explode(',', $data['tags'] ?? ''));

        return back()->with('success', 'Etiquetas atualizadas.');
    }

    public function toggleSensitive(Request $request, Complaint $complaint)
    {
        $this->authorize('updateStatus', $complaint);
        abort_unless($request->user()->can('complaints.view_sensitive'), 403);
        $complaint->update(['is_sensitive' => ! $complaint->is_sensitive]);
        AuditLogger::log('complaint.sensitive', $complaint, ($complaint->is_sensitive ? 'Marcada' : 'Desmarcada').' como sensível: '.$complaint->protocol);

        return back()->with('success', $complaint->is_sensitive ? 'Reclamação marcada como sensível (acesso restrito).' : 'Reclamação não é mais sensível.');
    }

    public function group(Request $request, Complaint $complaint, CollectiveDemandService $demands)
    {
        $this->authorize('group', $complaint);
        $data = $request->validate(['collective_demand_id' => ['required', 'integer', 'exists:collective_demands,id']]);
        $demand = CollectiveDemand::findOrFail($data['collective_demand_id']);
        $demands->attach($demand, [$complaint->id]);

        return back()->with('success', "Reclamação vinculada à demanda coletiva {$demand->code}.");
    }

    public function destroy(Complaint $complaint)
    {
        $this->authorize('delete', $complaint);
        $this->service->delete($complaint);

        return redirect()->route('admin.complaints.index')->with('success', 'Reclamação excluída.');
    }

    /** Texto público revisado pela equipe (comum às duas publicações) */
    protected function publicText(Request $request, bool $withSolution = false): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'solution_description' => [$withSolution ? 'nullable' : 'prohibited', 'string', 'max:5000'],
            'reviewed' => ['accepted'],
            'with_images' => ['nullable', 'boolean'],
        ], ['reviewed.accepted' => 'Confirme que o texto não contém dados pessoais antes de publicar.'], ['title' => 'título', 'description' => 'descrição']);
    }

    /**
     * Copia as fotos da reclamação para a publicação (versões públicas, sem metadados).
     * Só quando a equipe marca "Exibir as fotos" no formulário e a publicação ainda não tem imagens.
     */
    protected function copyImages(Complaint $complaint, \App\Models\CommunityPost $post, \App\Services\CommunityService $community): int
    {
        if ($post->images()->exists()) {
            return 0;
        }
        $count = 0;
        foreach ($complaint->attachments()->where('type', 'image')->take(4)->get() as $attachment) {
            $community->addImageFromAttachment($post, $attachment);
            $count++;
        }

        return $count;
    }

    /** Aprova a reclamação para o mural público (depois de revisada) ou a retira de lá */
    public function toggleMural(Request $request, Complaint $complaint)
    {
        $this->authorize('publish', $complaint);

        if ($complaint->mural_approved_at) {
            $complaint->forceFill(['mural_approved_at' => null, 'mural_approved_by' => null])->save();
            AuditLogger::log('complaint.mural_remove', $complaint, "Retirada do mural: {$complaint->protocol}");

            return back()->with('success', 'A reclamação foi retirada do mural.');
        }

        abort_unless($complaint->canGoToMural(), 422, 'Reclamações sensíveis, resolvidas ou arquivadas não vão para o mural.');
        $this->approveForMural($complaint, $request->user()->id);

        return back()->with('success', 'Aprovada: a reclamação já aparece no mural.');
    }

    protected function approveForMural(Complaint $complaint, int $userId): void
    {
        $complaint->forceFill(['mural_approved_at' => now(), 'mural_approved_by' => $userId])->save();
        AuditLogger::log('complaint.mural_approve', $complaint, "Aprovada para o mural: {$complaint->protocol}");
    }

    /** Exibe as fotos da reclamação numa publicação já existente */
    public function publishImages(Complaint $complaint, \App\Services\CommunityService $community)
    {
        $this->authorize('publish', $complaint);
        $post = $complaint->communityPosts()->firstOrFail();
        $count = $this->copyImages($complaint, $post, $community);
        AuditLogger::log('complaint.publish_images', $complaint, "Fotos de {$complaint->protocol} exibidas na publicação");

        return back()->with($count ? 'success' : 'info', $count ? 'Fotos adicionadas à publicação.' : 'Nenhuma foto para adicionar.');
    }

    protected function categoryFor(Complaint $complaint): ?int
    {
        return $complaint->complaint_category_id
            ?? ComplaintCategory::where('slug', 'outros')->value('id')
            ?? ComplaintCategory::value('id');
    }

    /**
     * Publica a reclamação na página inicial, em "Demandas em destaque".
     * O texto público é revisado pela equipe no próprio formulário antes de publicar.
     */
    public function publishFeatured(Request $request, Complaint $complaint, \App\Services\CommunityService $community)
    {
        $this->authorize('publish', $complaint);
        abort_if($complaint->status === ComplaintStatus::Resolved, 422, 'Reclamações resolvidas são publicadas nas resoluções.');

        $post = $complaint->communityPosts()->first();
        if ($post?->is_featured && $post->is_published) {
            return back()->with('info', 'Esta reclamação já está em Demandas em destaque.');
        }
        if (\App\Models\CommunityPost::openDemands()->where('is_featured', true)->count() >= \App\Models\CommunityPost::HOME_LIMIT) {
            return back()->with('error', 'Já existem '.\App\Models\CommunityPost::HOME_LIMIT.' demandas em destaque. Retire uma em "Resultados alcançados" antes de publicar outra.');
        }

        $data = $this->publicText($request);
        $withImages = $request->boolean('with_images');
        \Illuminate\Support\Facades\DB::transaction(function () use ($complaint, $data, $community, $post, $withImages) {
            $post = $community->save($post ?? new \App\Models\CommunityPost, [
                'complaint_id' => $complaint->id,
                'complaint_category_id' => $post?->complaint_category_id ?? $this->categoryFor($complaint),
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => $complaint->status,
                'is_published' => true,
            ]);
            $post->forceFill(['is_featured' => true])->save();
            if ($withImages) {
                $this->copyImages($complaint, $post, $community);
            }
        });
        AuditLogger::log('complaint.publish_featured', $complaint, "Reclamação {$complaint->protocol} publicada em Demandas em destaque");

        return back()->with('success', 'Publicada na página inicial, em Demandas em destaque.');
    }

    /**
     * Publica a reclamação resolvida direto na página de Resultados (resoluções).
     * Se ela já estava em Demandas em destaque, a mesma publicação vira um resultado.
     */
    public function publishResult(Request $request, Complaint $complaint, \App\Services\CommunityService $community)
    {
        $this->authorize('publish', $complaint);
        abort_unless($complaint->status === ComplaintStatus::Resolved, 422, 'Somente reclamações resolvidas podem ser publicadas nas resoluções.');

        $post = $complaint->communityPosts()->first();
        if ($post && $post->solution_stage === \App\Enums\SolutionStage::Verified) {
            return back()->with('info', 'Esta reclamação já foi publicada nas resoluções.');
        }

        $data = $this->publicText($request, true);
        $withImages = $request->boolean('with_images');
        \Illuminate\Support\Facades\DB::transaction(function () use ($complaint, $data, $community, $request, $post, $withImages) {
            $post = $community->save($post ?? new \App\Models\CommunityPost, [
                'complaint_id' => $complaint->id,
                'complaint_category_id' => $post?->complaint_category_id ?? $this->categoryFor($complaint),
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => ComplaintStatus::Resolved,
                'is_published' => true,
            ]);
            $post->forceFill([
                'is_featured' => false,
                'solution_stage' => \App\Enums\SolutionStage::Verified,
                'solution_description' => $data['solution_description'] ?? null,
                'solved_on' => now()->toDateString(),
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ])->save();
            if ($withImages) {
                $this->copyImages($complaint, $post, $community);
            }
        });
        AuditLogger::log('complaint.publish_result', $complaint, "Reclamação {$complaint->protocol} publicada nas resoluções");

        return back()->with('success', 'Publicada nas resoluções. Ela já aparece na página Resultados.');
    }

    public function toggleAttachment(Request $request, ComplaintAttachment $attachment)
    {
        $complaint = $attachment->complaint;
        $this->authorize('updateStatus', $complaint);
        $attachment->update(['is_authorized' => ! $attachment->is_authorized]);
        AuditLogger::log('attachment.authorize', $complaint, ($attachment->is_authorized ? 'Evidência autorizada' : 'Autorização removida').": {$attachment->original_name}");

        return back()->with('success', $attachment->is_authorized ? 'Evidência autorizada para relatórios e publicações.' : 'Autorização da evidência removida.');
    }

    public function purgePersonalData(Request $request, Complaint $complaint)
    {
        $this->authorize('viewPersonalData', $complaint);
        abort_unless($request->user()->isAdmin(), 403);
        $this->service->purgePersonalData($complaint);

        return back()->with('success', 'Dados pessoais do reclamante removidos (LGPD).');
    }

    /** Ações em lote */
    public function bulk(Request $request, CollectiveDemandService $demands)
    {
        $user = $request->user();
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:status,priority,assign,group,new_demand,archive,delete,mural'],
            'status' => ['required_if:action,status', 'nullable', Rule::enum(ComplaintStatus::class)],
            'priority' => ['required_if:action,priority', 'nullable', Rule::enum(Priority::class)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'collective_demand_id' => ['required_if:action,group', 'nullable', 'integer', 'exists:collective_demands,id'],
        ], ['ids.required' => 'Selecione ao menos uma reclamação.']);

        $complaints = Complaint::visibleTo($user)->whereIn('id', $data['ids'])->get();
        $count = 0;

        switch ($data['action']) {
            case 'mural':
                foreach ($complaints as $c) {
                    if ($user->can('publish', $c) && ! $c->mural_approved_at && $c->canGoToMural()) {
                        $this->approveForMural($c, $user->id);
                        $count++;
                    }
                }

                return back()->with('success', "{$count} reclamação(ões) aprovada(s) para o mural.");
            case 'new_demand':
                abort_unless($user->can('demands.manage'), 403);

                return redirect()->route('admin.demands.create', ['ids' => $complaints->pluck('id')->implode(',')]);
            case 'group':
                abort_unless($user->can('demands.manage'), 403);
                $count = $demands->attach(CollectiveDemand::findOrFail($data['collective_demand_id']), $complaints->pluck('id')->all());
                break;
            case 'status':
            case 'archive':
                $status = $data['action'] === 'archive' ? ComplaintStatus::Archived : ComplaintStatus::from($data['status']);
                foreach ($complaints as $c) {
                    if ($user->can('updateStatus', $c) && $this->service->changeStatus($c, $status, 'Atualização em lote pela equipe.')) {
                        $count++;
                    }
                }
                break;
            case 'delete':
                foreach ($complaints as $c) {
                    if ($user->can('delete', $c)) {
                        $this->service->delete($c);
                        $count++;
                    }
                }

                return back()->with('success', "{$count} reclamação(ões) excluída(s).");
            case 'priority':
                foreach ($complaints as $c) {
                    if ($user->can('updateStatus', $c)) {
                        $this->service->setPriority($c, Priority::from($data['priority']));
                        $count++;
                    }
                }
                break;
            case 'assign':
                $assignee = isset($data['assigned_to']) ? User::staff()->find($data['assigned_to']) : null;
                foreach ($complaints as $c) {
                    if ($user->can('assign', $c)) {
                        $this->service->assign($c, $assignee, 'Atribuição em lote.');
                        $count++;
                    }
                }
                break;
        }

        return back()->with('success', "{$count} reclamação(ões) atualizada(s).");
    }
}

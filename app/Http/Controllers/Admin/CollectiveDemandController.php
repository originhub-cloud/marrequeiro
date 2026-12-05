<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Services\AuditLogger;
use App\Services\CollectiveDemandService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CollectiveDemandController extends Controller
{
    public function __construct(protected CollectiveDemandService $service) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'categoria' => ['nullable', 'integer'],
        ]);

        return view('admin.demands.index', [
            'demands' => CollectiveDemand::with('category')->withCount('complaints')
                ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%")->orWhere('region', 'like', "%{$v}%")))
                ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($f['categoria'] ?? null, fn ($q, $v) => $q->where('complaint_category_id', $v))
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END DESC")
                ->latest()->paginate(20)->withQueryString(),
            'filters' => $f,
            'categories' => ComplaintCategory::ordered()->get(),
        ]);
    }

    public function create(Request $request)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));
        $complaints = Complaint::visibleTo($request->user())->whereIn('id', $ids)->with('category')->get();
        $first = $complaints->first();

        return view('admin.demands.form', [
            'demand' => new CollectiveDemand([
                'complaint_category_id' => $first?->complaint_category_id,
                'region' => $first?->region,
                'street' => $first?->street,
                'latitude' => $complaints->whereNotNull('latitude')->avg('latitude'),
                'longitude' => $complaints->whereNotNull('longitude')->avg('longitude'),
                'priority' => Priority::Normal,
                'status' => ComplaintStatus::Organizing,
                'affected_residents' => $complaints->count(),
            ]),
            'complaints' => $complaints,
            'categories' => ComplaintCategory::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $ids = array_map('intval', $request->input('complaint_ids', []));
        $ids = Complaint::visibleTo($request->user())->whereIn('id', $ids)->pluck('id')->all();

        $demand = $this->service->create($data, $ids);

        return redirect()->route('admin.demands.show', $demand)->with('success', "Demanda coletiva {$demand->code} criada.");
    }

    public function show(Request $request, CollectiveDemand $demand)
    {
        $demand->load(['category', 'creator', 'histories.user', 'communityPosts', 'responses.recipient']);

        return view('admin.demands.show', [
            'demand' => $demand,
            'complaints' => $demand->complaints()->with('category')->latest()->get(),
            'candidates' => Complaint::visibleTo($request->user())->doesntHave('collectiveDemands')
                ->where('complaint_category_id', $demand->complaint_category_id)
                ->open()->latest()->take(30)->get(),
        ]);
    }

    public function edit(CollectiveDemand $demand)
    {
        return view('admin.demands.form', [
            'demand' => $demand,
            'complaints' => collect(),
            'categories' => ComplaintCategory::ordered()->get(),
        ]);
    }

    public function update(Request $request, CollectiveDemand $demand)
    {
        $data = $this->validated($request, $demand);
        unset($data['status']);
        $demand->update($data);
        AuditLogger::log('demand.update', $demand, "Demanda {$demand->code} atualizada");

        return redirect()->route('admin.demands.show', $demand)->with('success', 'Demanda atualizada.');
    }

    public function destroy(CollectiveDemand $demand)
    {
        // As reclamações originais são preservadas; apenas o agrupamento é removido
        $demand->complaints()->detach();
        $demand->delete();
        AuditLogger::log('demand.delete', $demand, "Demanda {$demand->code} excluída (reclamações preservadas)");

        return redirect()->route('admin.demands.index')->with('success', 'Demanda coletiva excluída. As reclamações originais foram preservadas.');
    }

    public function attach(Request $request, CollectiveDemand $demand)
    {
        $data = $request->validate([
            'complaint_ids' => ['nullable', 'array'],
            'complaint_ids.*' => ['integer'],
            'protocols' => ['nullable', 'string', 'max:2000'],
        ]);
        $ids = $data['complaint_ids'] ?? [];
        if (! empty($data['protocols'])) {
            $protocols = array_filter(array_map(fn ($p) => \App\Services\CodeGenerator::normalizeProtocol($p), preg_split('/[\s,;]+/', $data['protocols'])));
            $ids = array_merge($ids, Complaint::whereIn('protocol', $protocols)->pluck('id')->all());
        }
        $ids = Complaint::visibleTo($request->user())->whereIn('id', $ids)->pluck('id')->all();
        if (! $ids) {
            return back()->withErrors(['complaint_ids' => 'Nenhuma reclamação válida informada.']);
        }
        $count = $this->service->attach($demand, $ids);

        return back()->with('success', "{$count} reclamação(ões) vinculada(s).");
    }

    public function detach(CollectiveDemand $demand, Complaint $complaint)
    {
        $this->service->detach($demand, $complaint);

        return back()->with('success', "{$complaint->protocol} desvinculada. A reclamação original foi preservada.");
    }

    public function updateStatus(Request $request, CollectiveDemand $demand)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'cascade' => ['nullable', 'boolean'],
        ]);
        $affected = $this->service->changeStatus($demand, ComplaintStatus::from($data['status']), $data['note'] ?? null, $request->boolean('cascade'));

        return back()->with('success', 'Status da demanda atualizado'.($affected ? " e aplicado a {$affected} reclamação(ões)." : '.'));
    }

    protected function validated(Request $request, ?CollectiveDemand $demand = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'complaint_category_id' => ['required', 'integer', 'exists:complaint_categories,id'],
            'region' => ['nullable', 'string', 'max:120'],
            'street' => ['nullable', 'string', 'max:160'],
            'reference_point' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'affected_residents' => ['required', 'integer', 'min:0', 'max:1000000'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => [$demand ? 'nullable' : 'required', Rule::enum(ComplaintStatus::class)],
        ], [], ['title' => 'título', 'description' => 'descrição', 'region' => 'região', 'affected_residents' => 'moradores afetados']);
    }
}

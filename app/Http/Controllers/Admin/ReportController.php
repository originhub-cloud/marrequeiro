<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Recipient;
use App\Models\Report;
use App\Services\AuditLogger;
use App\Services\ForwardingService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function __construct(protected ReportService $service) {}

    public function index()
    {
        return view('admin.reports.index', [
            'reports' => Report::with(['recipient', 'generator'])->withCount('complaints')->latest()->paginate(20),
        ]);
    }

    public function create(Request $request)
    {
        // Período padrão: o mês corrente
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        return view('admin.reports.create', [
            'start' => $start,
            'end' => $end,
            'categories' => ComplaintCategory::ordered()->get(),
            'recipients' => Recipient::active()->with('categories')->orderBy('name')->get(),
            'preselected' => array_filter(array_map('intval', explode(',', (string) $request->query('ids')))),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:complaint_categories,id'],
            'recipient_ids' => ['nullable', 'array'],
            'recipient_ids.*' => ['integer', 'exists:recipients,id'],
            'protocols' => ['nullable', 'string', 'max:4000'],
            'title' => ['nullable', 'string', 'max:255'],
            'exclude_sensitive' => ['nullable', 'boolean'],
        ], [], ['period_start' => 'início do período', 'period_end' => 'fim do período']);

        $complaintIds = [];
        if (! empty($data['protocols'])) {
            $protocols = array_filter(array_map(fn ($p) => \App\Services\CodeGenerator::normalizeProtocol($p), preg_split('/[\s,;]+/', $data['protocols'])));
            $complaintIds = Complaint::visibleTo($request->user())->whereIn('protocol', $protocols)->pluck('id')->all();
            if (! $complaintIds) {
                return back()->withInput()->withErrors(['protocols' => 'Nenhum protocolo válido encontrado.']);
            }
        }

        // Um relatório por destinatário (cada órgão recebe apenas o que é de sua competência), ou um geral
        $recipientIds = $data['recipient_ids'] ?? [null];
        $created = [];
        foreach ($recipientIds as $recipientId) {
            $created[] = $this->service->createDraft([
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'category_ids' => $data['category_ids'] ?? [],
                'recipient_id' => $recipientId,
                'complaint_ids' => $complaintIds,
                'title' => count($recipientIds) === 1 ? ($data['title'] ?? null) : null,
                'exclude_sensitive' => $request->boolean('exclude_sensitive'),
            ], $request->user()->id);
        }

        if (count($created) === 1) {
            return redirect()->route('admin.reports.show', $created[0])->with('success', 'Rascunho gerado. Revise o conteúdo antes de finalizar.');
        }

        return redirect()->route('admin.reports.index')->with('success', count($created).' rascunhos gerados (um por destinatário). Revise cada um antes de finalizar.');
    }

    public function show(Report $report)
    {
        $report->load(['recipient', 'generator', 'finalizer', 'forwardingBatches.recipient']);

        return view('admin.reports.show', [
            'report' => $report,
            'complaints' => $report->complaints()->with(['category', 'attachments' => fn ($q) => $q->where('type', 'image')])->orderBy('complaints.created_at')->get(),
            'recipients' => Recipient::active()->orderBy('name')->get(),
            'categories' => ComplaintCategory::withTrashed()->pluck('name', 'id'),
        ]);
    }

    /** Revisão do rascunho: textos, reclamações incluídas, evidências e versão restrita */
    public function update(Request $request, Report $report)
    {
        abort_unless($report->isDraft(), 403, 'Relatórios finalizados não podem ser alterados.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'executive_summary' => ['nullable', 'string', 'max:10000'],
            'conclusion' => ['nullable', 'string', 'max:10000'],
            'expected_actions' => ['nullable', 'string', 'max:10000'],
            'included' => ['nullable', 'array'],
            'included.*' => ['integer'],
            'evidence' => ['nullable', 'array'],
            'evidence.*' => ['integer'],
            'add_protocols' => ['nullable', 'string', 'max:4000'],
            'is_restricted' => ['nullable', 'boolean'],
            'restricted_justification' => ['nullable', 'string', 'max:2000', 'required_if:is_restricted,1'],
        ], ['restricted_justification.required_if' => 'Informe a base legal / justificativa para incluir a identificação dos reclamantes.']);

        if ($request->boolean('is_restricted') && ! $request->user()->can('reports.restricted')) {
            abort(403, 'Você não tem permissão para gerar relatórios restritos.');
        }

        $included = array_map('intval', $data['included'] ?? []);
        $evidence = array_map('intval', $data['evidence'] ?? []);
        $sync = collect($included)->mapWithKeys(fn ($id) => [$id => ['include_evidence' => in_array($id, $evidence, true)]])->all();

        if (! empty($data['add_protocols'])) {
            $protocols = array_filter(array_map(fn ($p) => \App\Services\CodeGenerator::normalizeProtocol($p), preg_split('/[\s,;]+/', $data['add_protocols'])));
            foreach (Complaint::visibleTo($request->user())->whereIn('protocol', $protocols)->pluck('id') as $id) {
                $sync[$id] ??= ['include_evidence' => true];
            }
        }

        $report->complaints()->sync($sync);
        $report->fill([
            'title' => $data['title'],
            'executive_summary' => $data['executive_summary'] ?? null,
            'conclusion' => $data['conclusion'] ?? null,
            'expected_actions' => $data['expected_actions'] ?? null,
            'is_restricted' => $request->boolean('is_restricted'),
            'restricted_justification' => $request->boolean('is_restricted') ? $data['restricted_justification'] : null,
        ])->save();
        $this->service->refreshStats($report);

        if ($request->boolean('regenerate_texts')) {
            $report->update(['executive_summary' => $this->service->suggestSummary($report), 'conclusion' => $this->service->suggestConclusion($report)]);
        }

        AuditLogger::log('report.update', $report, "Relatório {$report->number} revisado".($report->is_restricted ? ' (marcado como RESTRITO)' : ''));

        return back()->with('success', 'Relatório atualizado.');
    }

    /** Pré-visualização do PDF (não altera o status e não envia nada) */
    public function pdf(Report $report)
    {
        $this->guardRestricted($report);

        return $this->service->pdf($report)->stream("{$report->number}.pdf");
    }

    public function finalize(Request $request, Report $report)
    {
        abort_unless($report->isDraft(), 403);
        $this->guardRestricted($report);
        if ($report->complaints()->count() === 0) {
            return back()->with('error', 'Inclua ao menos uma reclamação antes de finalizar o relatório.');
        }
        $this->service->finalize($report);

        return back()->with('success', 'Relatório finalizado e PDF arquivado. Ele ainda NÃO foi enviado: registre um encaminhamento para controlar o envio.');
    }

    public function download(Report $report)
    {
        $this->guardRestricted($report);
        abort_unless($report->file_path && Storage::disk(config('voz.private_disk'))->exists($report->file_path), 404);
        AuditLogger::log('report.download', $report, "Download do relatório {$report->number}");

        return Storage::disk(config('voz.private_disk'))->download($report->file_path, "{$report->number}.pdf", ['Cache-Control' => 'private, no-store']);
    }

    /** Cria um encaminhamento em "Preparando" a partir do relatório, o envio é confirmado manualmente depois */
    public function forward(Request $request, Report $report, ForwardingService $forwardings)
    {
        abort_unless($request->user()->can('forwardings.manage'), 403);
        abort_if($report->isDraft(), 403, 'Finalize o relatório antes de encaminhá-lo.');
        $data = $request->validate([
            'recipient_ids' => ['required', 'array', 'min:1', 'max:50'],
            'recipient_ids.*' => ['integer', 'distinct', 'exists:recipients,id'],
        ], ['recipient_ids.required' => 'Selecione ao menos um destinatário.']);

        return ForwardingController::afterCreate($forwardings->createFromReport($report, $data['recipient_ids']));
    }

    public function destroy(Report $report)
    {
        abort_unless($report->isDraft(), 403, 'Relatórios finalizados são mantidos para histórico.');
        $report->delete();
        AuditLogger::log('report.delete', $report, "Rascunho {$report->number} excluído");

        return redirect()->route('admin.reports.index')->with('success', 'Rascunho excluído.');
    }

    protected function guardRestricted(Report $report): void
    {
        if ($report->is_restricted) {
            abort_unless(request()->user()->can('reports.restricted'), 403, 'Relatório restrito: acesso permitido apenas a quem tem a permissão específica.');
        }
    }
}

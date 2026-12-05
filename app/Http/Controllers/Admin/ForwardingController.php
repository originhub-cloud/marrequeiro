<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ForwardingChannel;
use App\Enums\ForwardingStatus;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Models\ForwardingBatch;
use App\Models\Recipient;
use App\Models\Report;
use App\Services\AuditLogger;
use App\Services\ForwardingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ForwardingController extends Controller
{
    public function __construct(protected ForwardingService $service) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'status' => ['nullable', Rule::enum(ForwardingStatus::class)],
            'destinatario' => ['nullable', 'integer'],
        ]);

        return view('admin.forwardings.index', [
            'batches' => ForwardingBatch::with(['recipient', 'report'])->withCount('complaints')
                ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($f['destinatario'] ?? null, fn ($q, $v) => $q->where('recipient_id', $v))
                ->latest()->paginate(20)->withQueryString(),
            'recipients' => Recipient::orderBy('name')->get(),
            'filters' => $f,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.forwardings.create', [
            'recipients' => Recipient::active()->orderBy('name')->get(),
            'reports' => Report::where('status', 'finalized')->latest()->take(30)->get(),
            'demands' => CollectiveDemand::whereNotIn('status', ['resolved', 'archived'])->withCount('complaints')->latest()->get(),
            'preDemand' => $request->integer('demand') ?: null,
            // Reclamações já registradas, para selecionar pelo protocolo
            'complaints' => Complaint::visibleTo($request->user())->with('category')
                ->where('status', '!=', \App\Enums\ComplaintStatus::Archived->value)
                ->latest()->take(300)->get(['id', 'protocol', 'title', 'status', 'complaint_category_id', 'created_at']),
            'preComplaints' => array_filter(array_map('intval', explode(',', (string) $request->query('ids')))),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient_ids' => ['required', 'array', 'min:1', 'max:50'],
            'recipient_ids.*' => ['integer', 'distinct', 'exists:recipients,id'],
            'report_id' => ['nullable', 'integer', 'exists:reports,id'],
            'subject' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'channel' => ['nullable', Rule::enum(ForwardingChannel::class)],
            'response_due_on' => ['nullable', 'date', 'after_or_equal:today'],
            'demand_ids' => ['nullable', 'array'],
            'demand_ids.*' => ['integer'],
            'complaint_ids' => ['nullable', 'array', 'max:300'],
            'complaint_ids.*' => ['integer'],
        ], ['recipient_ids.required' => 'Selecione ao menos um destinatário.'], ['recipient_ids' => 'destinatários', 'subject' => 'assunto']);

        // Só reclamações que o usuário pode ver
        $complaintIds = empty($data['complaint_ids']) ? []
            : Complaint::visibleTo($request->user())->whereIn('id', $data['complaint_ids'])->pluck('id')->all();
        if (! empty($data['report_id'])) {
            $complaintIds = array_merge($complaintIds, Report::find($data['report_id'])->complaints()->pluck('complaints.id')->all());
        }
        if (! $complaintIds && empty($data['demand_ids'])) {
            return back()->withInput()->withErrors(['complaint_ids' => 'Selecione ao menos uma reclamação, demanda ou relatório.']);
        }

        $batches = $this->service->createForRecipients($data, $data['recipient_ids'], $complaintIds, $data['demand_ids'] ?? []);

        return $this->afterCreate($batches);
    }

    /** Um encaminhamento: abre ele. Vários: volta à lista com os números criados. */
    public static function afterCreate(\Illuminate\Support\Collection $batches)
    {
        if ($batches->count() === 1) {
            return redirect()->route('admin.forwardings.show', $batches->first())
                ->with('success', "Encaminhamento {$batches->first()->number} criado em “Preparando”.");
        }

        return redirect()->route('admin.forwardings.index')
            ->with('success', $batches->count().' encaminhamentos criados em “Preparando” ('.$batches->pluck('number')->implode(', ').'). Confirme cada envio quando ele de fato ocorrer.');
    }

    public function show(ForwardingBatch $forwarding)
    {
        $forwarding->load(['recipient', 'report', 'histories.user', 'documents.uploader', 'responses', 'sender', 'creator']);

        return view('admin.forwardings.show', [
            'batch' => $forwarding,
            'complaints' => $forwarding->complaints()->with('category')->get(),
            'demands' => CollectiveDemand::whereIn('id', $forwarding->complaints()->pluck('forwarding_batch_complaints.collective_demand_id')->filter())->get(),
            'reports' => $forwarding->report ? collect() : Report::where('status', 'finalized')->latest()->take(30)->get(),
        ]);
    }

    /** Vincula um relatório finalizado a um encaminhamento criado sem relatório */
    public function attachReport(Request $request, ForwardingBatch $forwarding)
    {
        abort_if($forwarding->report_id, 422, 'Este encaminhamento já tem relatório.');
        $data = $request->validate(['report_id' => ['required', 'integer', Rule::exists('reports', 'id')->where('status', 'finalized')]]);
        $forwarding->forceFill(['report_id' => $data['report_id']])->save();
        AuditLogger::log('forwarding.attach_report', $forwarding, "Relatório vinculado ao encaminhamento {$forwarding->number}");

        return back()->with('success', 'Relatório vinculado ao encaminhamento.');
    }

    public function updateStatus(Request $request, ForwardingBatch $forwarding)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ForwardingStatus::class)],
            'channel' => ['nullable', 'required_if:status,sent', Rule::enum(ForwardingChannel::class)],
            'sent_at' => ['nullable', 'date', 'before_or_equal:now'],
            'external_protocol' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'receipts' => ['nullable', 'array', 'max:5'],
            'receipts.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ], ['channel.required_if' => 'Informe o meio de envio.']);

        $this->service->changeStatus($forwarding, ForwardingStatus::from($data['status']), $data, $request->file('receipts', []));

        return back()->with('success', 'Encaminhamento atualizado.');
    }

    public function destroy(ForwardingBatch $forwarding)
    {
        abort_unless($forwarding->status === ForwardingStatus::Preparing || $forwarding->status === ForwardingStatus::Ready, 403, 'Encaminhamentos já enviados são mantidos no histórico.');
        $forwarding->documents->each->delete();
        $forwarding->delete();
        AuditLogger::log('forwarding.delete', $forwarding, "Encaminhamento {$forwarding->number} excluído antes do envio");

        return redirect()->route('admin.forwardings.index')->with('success', 'Encaminhamento excluído.');
    }
}

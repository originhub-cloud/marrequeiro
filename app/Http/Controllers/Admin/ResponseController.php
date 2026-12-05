<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ResponseClassification;
use App\Http\Controllers\Controller;
use App\Models\CollectiveDemand;
use App\Models\Complaint;
use App\Models\ForwardingBatch;
use App\Models\Recipient;
use App\Models\RecipientResponse;
use App\Services\ResponseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResponseController extends Controller
{
    public function __construct(protected ResponseService $service) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'classificacao' => ['nullable', Rule::enum(ResponseClassification::class)],
            'destinatario' => ['nullable', 'integer'],
        ]);

        return view('admin.responses.index', [
            'responses' => RecipientResponse::with(['recipient', 'forwardingBatch', 'collectiveDemand', 'complaint', 'registrar'])
                ->when($f['classificacao'] ?? null, fn ($q, $v) => $q->where('classification', $v))
                ->when($f['destinatario'] ?? null, fn ($q, $v) => $q->where('recipient_id', $v))
                ->latest('received_at')->paginate(20)->withQueryString(),
            'recipients' => Recipient::orderBy('name')->get(),
            'filters' => $f,
        ]);
    }

    public function create(Request $request)
    {
        $batch = $request->integer('forwarding') ? ForwardingBatch::with('recipient')->find($request->integer('forwarding')) : null;

        return view('admin.responses.create', [
            'batch' => $batch,
            'recipients' => Recipient::orderBy('name')->get(),
            'batches' => ForwardingBatch::with('recipient')->latest()->take(50)->get(),
            'demands' => CollectiveDemand::latest()->take(100)->get(['id', 'code', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'forwarding_batch_id' => ['nullable', 'integer', 'exists:forwarding_batches,id'],
            'recipient_id' => ['required', 'integer', 'exists:recipients,id'],
            'collective_demand_id' => ['nullable', 'integer', 'exists:collective_demands,id'],
            'complaint_protocol' => ['nullable', 'string', 'max:20'],
            'received_at' => ['required', 'date', 'before_or_equal:now'],
            'content' => ['required', 'string', 'max:20000'],
            'classification' => ['required', Rule::enum(ResponseClassification::class)],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ], [], ['recipient_id' => 'destinatário', 'received_at' => 'data da resposta', 'content' => 'conteúdo', 'classification' => 'classificação']);

        if (! empty($data['complaint_protocol'])) {
            $complaint = Complaint::where('protocol', \App\Services\CodeGenerator::normalizeProtocol($data['complaint_protocol']))->first();
            if (! $complaint) {
                return back()->withInput()->withErrors(['complaint_protocol' => 'Protocolo não encontrado.']);
            }
            $data['complaint_id'] = $complaint->id;
        }

        $response = $this->service->register($data, $request->file('documents', []));

        return redirect()->route('admin.responses.show', $response)->with('success', 'Resposta registrada. Revise e publique um resumo para os moradores, se apropriado.');
    }

    public function show(RecipientResponse $response)
    {
        $response->load(['recipient', 'forwardingBatch', 'collectiveDemand', 'complaint', 'registrar', 'documents']);

        return view('admin.responses.show', [
            'response' => $response,
            'affected' => $this->service->affectedComplaints($response),
        ]);
    }

    public function publish(Request $request, RecipientResponse $response)
    {
        $data = $request->validate([
            'public_summary' => ['required', 'string', 'max:3000'],
            'reviewed' => ['accepted'],
        ], ['reviewed.accepted' => 'Confirme que o texto foi revisado e não contém dados sensíveis.']);
        $this->service->publish($response, $data['public_summary']);

        return back()->with('success', 'Resposta publicada no histórico público e moradores notificados.');
    }

    public function unpublish(RecipientResponse $response)
    {
        $this->service->unpublish($response);

        return back()->with('success', 'Resposta removida da exibição pública.');
    }
}

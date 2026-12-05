<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Services\CodeGenerator;
use Illuminate\Http\Request;

/**
 * Acompanhamento pelo número do protocolo.
 *
 * O protocolo é sequencial (fácil de lembrar) e, portanto, previsível. Por isso a consulta só pelo
 * protocolo mostra apenas o andamento: status, histórico público, encaminhamentos e respostas publicadas.
 * Título, descrição e evidências só aparecem para quem registrou, no mesmo aparelho, logo após o envio,
 * ou na área "Minhas reclamações" de quem tem conta.
 */
class TrackingController extends Controller
{
    protected const SESSION_KEY = 'tracking.complaint_ids';

    /** Registra na sessão que este visitante é quem registrou a reclamação (acesso completo) */
    public static function remember(Request $request, int $complaintId): void
    {
        $ids = collect($request->session()->get(self::SESSION_KEY, []))->push($complaintId)->unique()->take(-5)->values()->all();
        $request->session()->put(self::SESSION_KEY, $ids);
    }

    public static function hasAccess(Request $request, int $complaintId): bool
    {
        return in_array($complaintId, $request->session()->get(self::SESSION_KEY, []), true);
    }

    public function index()
    {
        return view('tracking.index');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'protocol' => ['required', 'string', 'max:20'],
        ], [], ['protocol' => 'protocolo']);

        $complaint = Complaint::where('protocol', CodeGenerator::normalizeProtocol($data['protocol']))->first();

        if (! $complaint) {
            return back()->withInput($request->only('protocol'))
                ->withErrors(['protocol' => 'Protocolo não encontrado. Confira o número e tente novamente.']);
        }

        $request->session()->put('tracking.current', $complaint->id);

        return redirect()->route('tracking.show');
    }

    public function show(Request $request)
    {
        $id = $request->session()->get('tracking.current');
        if (! $id) {
            return redirect()->route('tracking.index');
        }

        $full = self::hasAccess($request, $id);
        $complaint = Complaint::with(['category', 'publicHistories', 'responses' => fn ($q) => $q->where('is_public', true)->with('recipient')])
            ->findOrFail($id);
        if ($full) {
            $complaint->load('attachments');
        }

        return view('tracking.show', [
            'complaint' => $complaint,
            'publicForwardings' => $this->publicForwardings($complaint),
            'full' => $full,
        ]);
    }

    public function forget(Request $request)
    {
        $request->session()->forget([self::SESSION_KEY, 'tracking.current']);

        return redirect()->route('tracking.index')->with('success', 'Acompanhamento encerrado neste dispositivo.');
    }

    /** Encaminhamentos efetivamente enviados (sem observações internas) */
    public static function publicForwardings(Complaint $complaint)
    {
        return $complaint->forwardingBatches()->with('recipient')->get()
            ->filter(fn ($b) => $b->status->wasSent())
            ->map(fn ($b) => ['recipient' => $b->recipient->name, 'sent_at' => $b->sent_at, 'status' => $b->status])
            ->values();
    }
}

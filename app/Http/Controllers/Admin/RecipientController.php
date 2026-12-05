<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RecipientType;
use App\Http\Controllers\Controller;
use App\Models\ComplaintCategory;
use App\Models\Recipient;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecipientController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->limit(100)->toString();

        return view('admin.recipients.index', [
            'recipients' => Recipient::with('categories')->withCount('forwardingBatches')
                ->when($q, fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->orderByDesc('is_active')->orderBy('name')->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create()
    {
        return view('admin.recipients.form', ['recipient' => new Recipient(['is_active' => true]), 'categories' => ComplaintCategory::ordered()->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $recipient = DB::transaction(function () use ($data) {
            return Recipient::create($data + ['type' => RecipientType::Other, 'is_active' => true]);
        });
        AuditLogger::log('recipient.create', $recipient, "Destinatário criado: {$recipient->name}");

        return redirect()->route('admin.recipients.index')->with('success', 'Destinatário cadastrado.');
    }

    public function edit(Recipient $recipient)
    {
        return view('admin.recipients.form', ['recipient' => $recipient->load('categories'), 'categories' => ComplaintCategory::ordered()->get()]);
    }

    public function update(Request $request, Recipient $recipient)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($recipient, $data) {
            $recipient->update($data);
        });
        AuditLogger::log('recipient.update', $recipient, "Destinatário atualizado: {$recipient->name}");

        return redirect()->route('admin.recipients.index')->with('success', 'Destinatário atualizado.');
    }

    public function destroy(Recipient $recipient)
    {
        if ($recipient->forwardingBatches()->exists()) {
            $recipient->update(['is_active' => false]);

            return back()->with('warning', 'Este destinatário possui encaminhamentos registrados e foi apenas desativado, para preservar o histórico.');
        }
        $recipient->delete();
        AuditLogger::log('recipient.delete', $recipient, "Destinatário excluído: {$recipient->name}");

        return back()->with('success', 'Destinatário excluído.');
    }

    protected function validated(Request $request): array
    {
        // Cadastro simplificado: nome, WhatsApp e e-mail (o WhatsApp fica na coluna "phone")
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s()+-]{8,30}$/'],
            'email' => ['nullable', 'email', 'max:255'],
        ], ['phone.regex' => 'Informe um número de WhatsApp válido, com DDD.'], ['name' => 'nome', 'phone' => 'WhatsApp']);
    }
}

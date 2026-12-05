<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $only = $request->string('filtro')->toString();

        return view('admin.contact-messages.index', [
            'messages' => ContactMessage::query()
                ->when($only === 'nao-lidas', fn ($q) => $q->whereNull('read_at'))
                ->latest()->paginate(25)->withQueryString(),
            'only' => $only,
            'unread' => ContactMessage::whereNull('read_at')->count(),
        ]);
    }

    public function show(ContactMessage $message)
    {
        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.contact-messages.show', ['message' => $message]);
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();
        AuditLogger::log('contact.delete', null, "Mensagem de contato #{$message->id} excluída");

        return redirect()->route('admin.contact-messages.index')->with('success', 'Mensagem excluída.');
    }
}

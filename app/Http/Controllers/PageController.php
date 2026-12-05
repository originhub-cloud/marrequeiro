<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Setting;
use App\Notifications\StaffNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function how()
    {
        return view('pages.how');
    }

    public function categories()
    {
        return view('pages.categories', ['categories' => \App\Models\ComplaintCategory::active()->ordered()->get()]);
    }

    public function about()
    {
        return view('pages.about');
    }

    public function privacy()
    {
        return view('pages.privacy', ['retention' => (int) Setting::get('retention_months', 24)]);
    }

    public function terms()
    {
        return view('pages.terms');
    }

    public function contact(Request $request)
    {
        // Marca o momento de abertura do formulário (proteção contra envios automatizados)
        $request->session()->put('contact_form_at', now()->timestamp);

        return view('pages.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'website' => ['nullable', 'max:0'], // honeypot: deve ficar vazio
            'privacy' => ['accepted'],
        ], [
            'website.max' => 'Não foi possível enviar sua mensagem.',
            'privacy.accepted' => 'É necessário concordar com a Política de Privacidade.',
        ], ['name' => 'nome', 'subject' => 'assunto', 'message' => 'mensagem']);

        $openedAt = (int) $request->session()->pull('contact_form_at', 0);
        if (! $openedAt || now()->timestamp - $openedAt < 3) {
            return back()->withInput()->withErrors(['message' => 'Não foi possível enviar sua mensagem. Aguarde alguns segundos e tente novamente.']);
        }

        $message = ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ]);

        NotificationService::staff('contact.view', new StaffNotification(
            StaffNotification::CONTACT_MESSAGE, 'Nova mensagem de contato', $message->subject, route('admin.contact-messages.show', $message)
        ));

        return redirect()->route('pages.contact')->with('success', 'Mensagem enviada! Nossa equipe responderá assim que possível.');
    }
}

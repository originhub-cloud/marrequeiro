@extends('layouts.public', ['title' => 'Contato', 'noFlash' => true, 'description' => 'Fale com a equipe do Voz do Marrequeiro: dúvidas, sugestões e parcerias.'])

@section('hero')
<x-page-hero eyebrow="Contato" icon="message" title="Fale com a equipe" description="Dúvidas, sugestões ou parcerias. Para registrar um problema da comunidade, use o formulário de reclamação." />
@endsection

@section('content')
@php $s = \App\Models\Setting::allCached(); @endphp
<div class="container-page py-10">
    <div class="mx-auto grid max-w-5xl gap-8 lg:grid-cols-3">
        <form method="POST" action="{{ route('pages.contact.send') }}" class="card space-y-5 p-6 sm:p-8 lg:col-span-2" data-loading novalidate>
            @csrf
            <x-flash />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="name" label="Nome" required autocomplete="name" maxlength="120" />
                <x-field name="email" label="E-mail" type="email" required autocomplete="email" maxlength="160" />
                <x-field name="phone" label="Telefone (opcional)" type="tel" autocomplete="tel" maxlength="30" />
                <x-field name="subject" label="Assunto" required maxlength="160" />
            </div>
            <x-field name="message" label="Mensagem" type="textarea" rows="6" required maxlength="4000" />
            {{-- Honeypot anti-spam: invisível para pessoas --}}
            <div class="absolute -left-[9999px]" aria-hidden="true"><label for="website">Não preencha</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
            <x-field name="privacy" type="checkbox" label="Concordo que meus dados sejam usados apenas para responder a esta mensagem, conforme a Política de Privacidade." />
            <button class="btn-primary"><x-icon name="send" class="h-4 w-4" /> Enviar mensagem</button>
        </form>
        <aside class="space-y-4">
            <div class="card space-y-3 p-6 text-sm">
                <h2 class="font-bold">Outros canais</h2>
                @if(!empty($s['contact_email']))<p class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 text-brand-500" /> {{ $s['contact_email'] }}</p>@endif
                @if(!empty($s['contact_phone']))<p class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 text-brand-500" /> {{ $s['contact_phone'] }}</p>@endif
                @if(!empty($s['contact_address']))<p class="flex items-center gap-2"><x-icon name="pin" class="h-4 w-4 text-brand-500" /> {{ $s['contact_address'] }}</p>@endif
                @if(!empty($s['instagram_url']))<p class="flex items-center gap-2"><x-icon name="instagram" class="h-4 w-4 text-brand-500" /> <a class="font-semibold text-brand-600 hover:underline" href="{{ $s['instagram_url'] }}" target="_blank" rel="noopener noreferrer">Instagram</a></p>@endif
                @if(empty($s['contact_email']) && empty($s['contact_phone']) && empty($s['instagram_url']))<p class="text-muted">Use o formulário ao lado.</p>@endif
            </div>
            <div class="rounded-2xl bg-red-50 p-5 text-sm text-red-900">
                <p class="font-bold">Emergência?</p>
                <p class="mt-1">Esta plataforma não atende emergências. Ligue 190 (Polícia), 192 (SAMU) ou 193 (Bombeiros).</p>
            </div>
        </aside>
    </div>
</div>
@endsection

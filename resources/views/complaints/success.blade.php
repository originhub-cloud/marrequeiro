@extends('layouts.public', ['title' => 'Reclamação registrada', 'noindex' => true])

@section('content')
@php
    $trackingUrl = preg_replace('#^https?://#', '', route('tracking.index'));
@endphp
<div class="container-page py-5 sm:py-12">
    <div class="mx-auto max-w-2xl animate-fade-up">
        <div class="card overflow-hidden">
            <div class="bg-gradient-to-br from-leaf-600 to-leaf-500 px-6 py-8 text-center text-white sm:py-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white/15 ring-8 ring-white/10 sm:h-16 sm:w-16"><x-icon name="check" class="h-8 w-8" stroke="2.5" /></span>
                <h1 class="mt-4 text-2xl font-extrabold sm:text-3xl">Reclamação registrada!</h1>
                <p class="mt-2 text-white/90">Obrigado por fazer a sua parte. Sua voz foi ouvida.</p>
            </div>

            <div class="p-5 sm:p-8" x-data="{ copied: false }">
                <div class="rounded-2xl border-2 border-brand-500 bg-brand-50 p-5 text-center">
                    <p class="text-xs font-bold uppercase tracking-wide text-brand-700">Seu protocolo</p>
                    <p class="mt-1 font-mono text-4xl font-extrabold tracking-wider text-brand-900 sm:text-5xl">{{ $receipt['protocol'] }}</p>
                    <button type="button" class="btn-ghost btn-sm mt-2" @click="navigator.clipboard?.writeText('{{ $receipt['protocol'] }}'); copied = true">
                        <x-icon name="copy" class="h-4 w-4" /><span x-text="copied ? 'Copiado' : 'Copiar número'">Copiar número</span>
                    </button>
                </div>
                <p class="mt-3 text-center text-sm text-muted">Guarde este número: é com ele que você acompanha a reclamação.</p>

                <dl class="mt-6 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-muted">Reclamação</dt><dd class="text-right font-semibold">{{ $receipt['title'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Registrada em</dt><dd class="font-semibold">{{ $receipt['created_at'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Modalidade</dt><dd class="font-semibold">{{ $receipt['anonymous'] ? 'Anônima' : 'Identificada' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Status</dt><dd><x-status-badge :status="\App\Enums\ComplaintStatus::Received" /></dd></div>
                </dl>

                {{-- Card do protocolo gerado no aparelho, pronto para compartilhar --}}
                <section class="mt-8 border-t border-line pt-6" aria-labelledby="compartilhar"
                         x-data="shareCard({{ json_encode([
                             'protocol' => $receipt['protocol'],
                             'date' => substr($receipt['created_at'], 0, 10),
                             'url' => $trackingUrl,
                             'logo' => asset('images/brasao-lg.png'),
                         ]) }})">
                    <h2 id="compartilhar" class="font-bold text-ink">Salve ou compartilhe seu protocolo</h2>
                    <p class="mt-1 text-sm text-muted">A imagem mostra só o número do protocolo e a data, nada do que você escreveu.</p>

                    <div class="mx-auto mt-4 w-56 sm:w-64">
                        <div x-show="busy" class="flex aspect-[4/5] items-center justify-center rounded-2xl bg-surface text-sm text-muted">Gerando imagem…</div>
                        <img x-cloak x-show="!busy && preview" :src="preview" alt="Imagem com o protocolo {{ $receipt['protocol'] }}" class="w-full rounded-2xl shadow-lift ring-1 ring-black/5">
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        <button type="button" class="btn-green btn-lg" :disabled="busy || !blob" @click="share()">
                            <x-icon name="share" class="h-5 w-5" /> <span x-text="canShareFiles ? 'Compartilhar imagem' : 'Baixar imagem'">Compartilhar imagem</span>
                        </button>
                        <a href="{{ route('tracking.show') }}" class="btn-secondary btn-lg"><x-icon name="search" class="h-4 w-4" /> Acompanhar agora</a>
                    </div>
                    <p class="mt-2 text-center text-xs text-brand-700" x-show="message" x-text="message" role="status"></p>
                </section>

                <div class="mt-8 border-t border-line pt-6 text-sm text-muted">
                    <h2 class="font-bold text-ink">E agora?</h2>
                    <ol class="mt-3 space-y-2">
                        <li class="flex gap-2"><span class="font-bold text-brand-600">1.</span> Nossa equipe vai analisar sua reclamação.</li>
                        <li class="flex gap-2"><span class="font-bold text-brand-600">2.</span> Reclamações parecidas serão agrupadas para ganhar força.</li>
                        <li class="flex gap-2"><span class="font-bold text-brand-600">3.</span> A demanda será encaminhada aos responsáveis, e cada passo aparece no acompanhamento.</li>
                    </ol>
                    <a href="{{ route('home') }}" class="mt-6 inline-flex font-semibold text-brand-600 hover:underline">← Voltar ao início</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

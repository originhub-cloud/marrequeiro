@extends('layouts.admin', ['title' => 'Resposta'])

@section('content')
<x-admin.header :title="'Resposta de '.$response->recipient->name" :description="'Recebida em '.$response->received_at->format('d/m/Y H:i').' · registrada por '.($response->registrar?->name ?? '-')" :back="route('admin.responses.index')" />

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <section class="card p-6">
            <div class="flex flex-wrap gap-2">
                <x-badge :tone="$response->classification->tone()">{{ $response->classification->label() }}</x-badge>
                @if($response->is_public)<x-badge tone="green">Publicada em {{ $response->published_at?->format('d/m/Y') }}</x-badge>@else<x-badge tone="gray">Não publicada</x-badge>@endif
            </div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Encaminhamento</dt><dd class="font-semibold">@if($response->forwardingBatch)<a class="text-brand-700 hover:underline" href="{{ route('admin.forwardings.show', $response->forwardingBatch) }}">{{ $response->forwardingBatch->number }}</a> · enviado em {{ $response->forwardingBatch->sent_at?->format('d/m/Y') ?? '-' }}@else · @endif</dd></div>
                <div><dt class="text-muted">Demanda coletiva</dt><dd class="font-semibold">@if($response->collectiveDemand)<a class="text-brand-700 hover:underline" href="{{ route('admin.demands.show', $response->collectiveDemand) }}">{{ $response->collectiveDemand->code }}</a>@else · @endif</dd></div>
                <div><dt class="text-muted">Reclamação</dt><dd class="font-semibold">@if($response->complaint)<a class="text-brand-700 hover:underline" href="{{ route('admin.complaints.show', $response->complaint) }}">{{ $response->complaint->protocol }}</a>@else · @endif</dd></div>
            </dl>
            <h2 class="mt-6 text-sm font-bold uppercase tracking-wide text-muted">Conteúdo integral (interno)</h2>
            <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed">{{ $response->content }}</p>
        </section>
        @if($response->documents->isNotEmpty())
            <section class="card p-6"><h2 class="font-bold">Anexos</h2>
                <ul class="mt-3 space-y-2">@foreach($response->documents as $doc)<li class="flex items-center justify-between rounded-xl border border-line p-3 text-sm"><span>{{ $doc->original_name }} <span class="text-xs text-muted">({{ $doc->humanSize() }})</span></span><a href="{{ route('admin.documents.show', $doc) }}" class="btn-ghost btn-sm"><x-icon name="download" class="h-4 w-4" /> Baixar</a></li>@endforeach</ul>
            </section>
        @endif
        <section class="card p-6">
            <h2 class="font-bold">Reclamações afetadas ({{ $affected->count() }})</h2>
            <ul class="mt-3 divide-y divide-line">
                @forelse($affected as $c)
                    <li class="flex items-center justify-between gap-2 py-2 text-sm"><a href="{{ route('admin.complaints.show', $c) }}" class="hover:text-brand-700"><span class="font-mono text-xs">{{ $c->protocol }}</span> · {{ $c->title }}</a><x-status-badge :status="$c->status" /></li>
                @empty
                    <li class="py-2 text-sm text-muted">Nenhuma reclamação vinculada a esta resposta.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <aside>
        <section class="card p-5">
            <h2 class="font-bold">Publicar no histórico público</h2>
            <p class="mt-1 text-xs text-muted">Escreva um resumo revisado, sem dados pessoais ou informações sensíveis. Ele aparecerá no acompanhamento de cada morador afetado e no mural, e os moradores serão notificados.</p>
            <form method="POST" action="{{ route('admin.responses.publish', $response) }}" class="mt-3 space-y-3" data-loading>
                @csrf
                <textarea name="public_summary" rows="5" class="input" required maxlength="3000" aria-label="Resumo público">{{ old('public_summary', $response->public_summary) }}</textarea>
                @error('public_summary')<p class="error">{{ $message }}</p>@enderror
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="reviewed" value="1" class="checkbox mt-0.5" required> Revisei o texto e removi dados sensíveis.</label>
                @error('reviewed')<p class="error">{{ $message }}</p>@enderror
                <button class="btn-primary w-full">{{ $response->is_public ? 'Atualizar publicação' : 'Publicar' }}</button>
            </form>
            @if($response->is_public)
                <form method="POST" action="{{ route('admin.responses.unpublish', $response) }}" class="mt-2" data-confirm="Remover a resposta da exibição pública?">@csrf<button class="btn-ghost btn-sm w-full text-red-600">Despublicar</button></form>
            @endif
        </section>
    </aside>
</div>
@endsection

@extends('layouts.public', ['title' => 'Acompanhar reclamação', 'description' => 'Digite o número do protocolo e veja o andamento da sua reclamação.'])

@section('hero')
<x-page-hero eyebrow="Acompanhamento" icon="search" title="Acompanhe sua reclamação" description="Digite o número do protocolo que você recebeu ao registrar a reclamação." />
@endsection

@section('content')
<div class="container-page py-6 sm:py-10">
    <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-5 lg:gap-8">
        <div class="card p-5 sm:p-8 lg:col-span-3">
            <h2 class="text-xl font-bold">Consultar protocolo</h2>
            @error('protocol')
                <div role="alert" class="mt-4 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-800"><x-icon name="alert" class="h-5 w-5 shrink-0" />{{ $message }}</div>
            @enderror
            <form method="POST" action="{{ route('tracking.lookup') }}" class="mt-5 space-y-5" data-loading>
                @csrf
                <div>
                    <label for="protocol" class="label">Número do protocolo</label>
                    <input id="protocol" name="protocol" value="{{ old('protocol') }}" required maxlength="10" autocomplete="off"
                           inputmode="numeric" data-protocol-mask autofocus
                           class="input text-center font-mono text-2xl font-bold tracking-[.2em]" placeholder="01-12-26"
                           aria-describedby="protocol-hint">
                    <p id="protocol-hint" class="hint">Digite apenas os números. Os traços aparecem sozinhos.</p>
                </div>
                <button class="btn-primary btn-lg w-full"><x-icon name="search" class="h-4 w-4" /> Consultar</button>
            </form>
        </div>
        <aside class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-line bg-white p-5 text-sm text-muted sm:p-6">
                <h3 class="flex items-center gap-2 font-bold text-ink"><x-icon name="lock" class="h-4 w-4 text-brand-500" /> Sua privacidade</h3>
                <p class="mt-2">Pelo protocolo é possível ver apenas o andamento: status, encaminhamentos e respostas. O texto da reclamação, os anexos e qualquer dado pessoal não aparecem nesta consulta.</p>
            </div>
            @auth
                <a href="{{ route('my-complaints.index') }}" class="btn-secondary w-full">Minhas reclamações</a>
            @endauth
        </aside>
    </div>
</div>
@endsection

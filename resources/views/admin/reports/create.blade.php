@extends('layouts.admin', ['title' => 'Gerar relatório'])

@section('content')
<x-admin.header title="Gerar relatório" description="Um rascunho é criado para revisão. Você poderá ajustar textos, reclamações incluídas e evidências antes de finalizar." :back="route('admin.reports.index')" />

<form method="POST" action="{{ route('admin.reports.store') }}" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    <div class="card space-y-6 p-6 xl:col-span-2">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="period_start" label="Início do período" type="date" :value="$start->toDateString()" required />
            <x-field name="period_end" label="Fim do período" type="date" :value="$end->toDateString()" required />
        </div>
        <x-field name="title" label="Título (opcional)" placeholder="Gerado automaticamente se vazio" maxlength="255" />
        <fieldset>
            <legend class="label">Categorias</legend>
            <p class="hint mb-2">Deixe em branco para incluir todas (ou a competência do destinatário selecionado).</p>
            <div class="grid gap-1.5 sm:grid-cols-3">
                @foreach($categories as $c)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" class="checkbox" @checked(in_array($c->id, old('category_ids', [])))> {{ $c->name }}</label>@endforeach
            </div>
        </fieldset>
        <x-field name="protocols" label="Demandas específicas (opcional)" type="textarea" rows="3" placeholder="01-12-26, 02-12-26" hint="Se informar protocolos, o relatório conterá somente essas reclamações (ignora período e categorias)." />
        <label class="flex items-start gap-3 rounded-xl border border-line p-3 text-sm">
            <input type="checkbox" name="exclude_sensitive" value="1" class="mt-0.5 rounded border-line text-brand-600" @checked(old('exclude_sensitive'))>
            <span><strong class="block">Deixar de fora as reclamações sensíveis</strong><span class="text-muted">Por padrão elas entram (ex.: Segurança), com as evidências desmarcadas para você decidir na revisão.</span></span>
        </label>
    </div>
    <div class="space-y-6">
        <fieldset class="card p-5">
            <legend class="sr-only">Destinatários</legend>
            <h2 class="font-bold">Destinatários</h2>
            <p class="mt-1 text-xs text-muted">Selecione um ou mais: será gerado um relatório por órgão, apenas com as demandas de sua competência. Sem seleção = relatório geral.</p>
            @if($recipients->isEmpty())
                <p class="mt-3 text-sm text-muted">Nenhum destinatário ativo. <a href="{{ route('admin.recipients.create') }}" class="font-semibold text-brand-600">Cadastrar</a></p>
            @else
                <div class="mt-3 max-h-72 space-y-2 overflow-y-auto">
                    @foreach($recipients as $r)
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="recipient_ids[]" value="{{ $r->id }}" class="checkbox mt-0.5"><span><span class="font-semibold">{{ $r->name }}</span><span class="block text-xs text-muted">{{ $r->categories->pluck('name')->implode(', ') ?: 'Sem competência definida (todas)' }}</span></span></label>
                    @endforeach
                </div>
            @endif
        </fieldset>
        <div class="card p-5">
            <button class="btn-primary w-full"><x-icon name="file" class="h-4 w-4" /> Gerar rascunho</button>
            <p class="mt-3 text-xs text-muted">Relatórios comuns não contêm dados pessoais dos reclamantes.</p>
        </div>
    </div>
</form>
@endsection

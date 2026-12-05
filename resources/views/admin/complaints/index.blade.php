@extends('layouts.admin', ['title' => 'Reclamações'])

@section('content')
<x-admin.header title="Reclamações" description="Analise, priorize, atribua e agrupe as reclamações recebidas." />

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8" aria-label="Filtros">
    <div class="sm:col-span-2"><label class="sr-only" for="q">Buscar</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Protocolo, título, rua…"></div>
    <select name="status" class="input" aria-label="Status"><option value="">Status</option>@foreach(\App\Enums\ComplaintStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="categoria" class="input" aria-label="Categoria"><option value="">Categoria</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(($filters['categoria'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="prioridade" class="input" aria-label="Prioridade"><option value="">Prioridade</option>@foreach(\App\Enums\Priority::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['prioridade'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="regiao" class="input" aria-label="Região"><option value="">Região</option>@foreach($regions as $r)<option value="{{ $r }}" @selected(($filters['regiao'] ?? '') === $r)>{{ $r }}</option>@endforeach</select>
    <select name="responsavel" class="input" aria-label="Responsável">
        <option value="">Responsável</option>
        <option value="eu" @selected(($filters['responsavel'] ?? '') === 'eu')>Atribuídas a mim</option>
        <option value="nenhum" @selected(($filters['responsavel'] ?? '') === 'nenhum')>Sem responsável</option>
        @foreach($staff as $s)<option value="{{ $s->id }}" @selected(($filters['responsavel'] ?? '') == $s->id)>{{ $s->name }}</option>@endforeach
    </select>
    <div class="flex gap-2">
        <button class="btn-primary flex-1 px-3"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
        @if(array_filter($filters))<a href="{{ route('admin.complaints.index') }}" class="btn-ghost px-3" title="Limpar filtros"><x-icon name="x" class="h-4 w-4" /><span class="sr-only">Limpar</span></a>@endif
    </div>
    <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4 xl:col-span-8">
        <label class="flex items-center gap-2 text-sm"><span class="text-muted">De</span><input type="date" name="de" value="{{ $filters['de'] ?? '' }}" class="input min-h-[36px] w-auto py-1"></label>
        <label class="flex items-center gap-2 text-sm"><span class="text-muted">Até</span><input type="date" name="ate" value="{{ $filters['ate'] ?? '' }}" class="input min-h-[36px] w-auto py-1"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="sem_demanda" value="1" class="checkbox" @checked($filters['sem_demanda'] ?? false)> Sem demanda coletiva</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="mural" value="pendente" class="checkbox" @checked(($filters['mural'] ?? '') === 'pendente')> Aguardando aprovação para o mural</label>
        @can('complaints.view_sensitive')
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="sensivel" value="1" class="checkbox" @checked(($filters['sensivel'] ?? '') === '1')> Somente sensíveis</label>
        @endcan
    </div>
</form>

<form method="POST" action="{{ route('admin.complaints.bulk') }}" x-data="{ selected: 0, action: '' }" @submit="if (action === 'delete' && ! confirm('Excluir as reclamações selecionadas? As evidências e os dados pessoais serão apagados. Esta ação não pode ser desfeita.')) $event.preventDefault()" @change="selected = $el.querySelectorAll('input[data-check-item]:checked').length">
    @csrf
    <div x-show="selected > 0" x-cloak x-transition class="card sticky top-20 z-20 mb-4 flex flex-wrap items-center gap-2 border-brand-200 bg-brand-50 p-3">
        <span class="text-sm font-semibold text-brand-800"><span x-text="selected"></span> selecionada(s)</span>
        <select name="action" x-model="action" class="input min-h-[36px] w-auto py-1" aria-label="Ação em lote">
            <option value="">Escolha uma ação…</option>
            <option value="status">Alterar status</option>
            <option value="priority">Definir prioridade</option>
            <option value="assign">Atribuir responsável</option>
            @can('demands.manage')
                <option value="new_demand">Criar demanda coletiva</option>
                <option value="group">Vincular a demanda existente</option>
            @endcan
            <option value="archive">Arquivar</option>
            @can('complaints.publish')<option value="mural">Aprovar para o mural</option>@endcan
            @can('complaints.delete')<option value="delete">Excluir</option>@endcan
        </select>
        <select name="status" x-show="action === 'status'" class="input min-h-[36px] w-auto py-1" aria-label="Novo status">@foreach(\App\Enums\ComplaintStatus::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
        <select name="priority" x-show="action === 'priority'" class="input min-h-[36px] w-auto py-1" aria-label="Prioridade">@foreach(\App\Enums\Priority::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
        <select name="assigned_to" x-show="action === 'assign'" class="input min-h-[36px] w-auto py-1" aria-label="Responsável"><option value="">Nenhum</option>@foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <select name="collective_demand_id" x-show="action === 'group'" class="input min-h-[36px] w-auto py-1" aria-label="Demanda coletiva">@foreach($demands as $d)<option value="{{ $d->id }}">{{ $d->code }} · {{ \Illuminate\Support\Str::limit($d->title, 40) }}</option>@endforeach</select>
        <button class="btn-dark btn-sm" :disabled="!action">Aplicar</button>
    </div>

    <div class="card overflow-hidden">
        @if($complaints->isEmpty())
            <x-empty-state class="m-4 border-0" icon="inbox" title="Nenhuma reclamação encontrada" description="{{ array_filter($filters) ? 'Ajuste os filtros para ver outros resultados.' : 'As reclamações registradas pelos moradores aparecerão aqui.' }}" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th class="w-10"><input type="checkbox" class="checkbox" data-check-all="c" aria-label="Selecionar todas"></th>
                            <th><x-admin.sort field="protocol" label="Protocolo" :sort="$sort" :dir="$dir" /></th>
                            <th><x-admin.sort field="title" label="Título" :sort="$sort" :dir="$dir" /></th>
                            <th>Categoria</th>
                            <th><x-admin.sort field="region" label="Região" :sort="$sort" :dir="$dir" /></th>
                            <th><x-admin.sort field="created_at" label="Data" :sort="$sort" :dir="$dir" /></th>
                            <th><x-admin.sort field="status" label="Status" :sort="$sort" :dir="$dir" /></th>
                            <th><x-admin.sort field="priority" label="Prioridade" :sort="$sort" :dir="$dir" /></th>
                            <th>Responsável</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($complaints as $c)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $c->id }}" class="checkbox" data-check-item="c" aria-label="Selecionar {{ $c->protocol }}"></td>
                                <td class="whitespace-nowrap font-mono text-xs font-semibold"><a href="{{ route('admin.complaints.show', $c) }}" class="text-brand-700 hover:underline">{{ $c->protocol }}</a></td>
                                <td class="max-w-xs">
                                    <a href="{{ route('admin.complaints.show', $c) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $c->title }}</a>
                                    <div class="mt-0.5 flex flex-wrap gap-1">
                                        @if($c->is_sensitive)<x-badge tone="red" :dot="false"><x-icon name="lock" class="h-3 w-3" /> Sensível</x-badge>@endif
                                        @if($c->is_anonymous)<x-badge tone="gray" :dot="false">Anônima</x-badge>@endif
                                        @foreach($c->collectiveDemands as $d)<x-badge tone="purple" :dot="false">{{ $d->code }}</x-badge>@endforeach
                                        @foreach($c->tags ?? [] as $t)<span class="rounded bg-surface px-1.5 text-[11px] text-muted">#{{ $t }}</span>@endforeach
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-xs">{{ $c->category->name }}</td>
                                <td class="whitespace-nowrap text-xs">{{ $c->region ?: '-' }}</td>
                                <td class="whitespace-nowrap text-xs text-muted">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                                <td><x-status-badge :status="$c->status" /></td>
                                <td><x-badge :tone="$c->priority->tone()">{{ $c->priority->label() }}</x-badge></td>
                                <td class="whitespace-nowrap text-xs">{{ $c->assignee?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line p-4">{{ $complaints->links() }}</div>
        @endif
    </div>
</form>
@endsection

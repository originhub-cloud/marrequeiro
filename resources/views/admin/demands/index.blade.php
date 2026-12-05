@extends('layouts.admin', ['title' => 'Demandas coletivas'])

@section('content')
<x-admin.header title="Demandas coletivas" description="Agrupamentos de reclamações sobre o mesmo problema. As reclamações originais são sempre preservadas.">
    <a href="{{ route('admin.complaints.index', ['sem_demanda' => 1]) }}" class="btn-secondary"><x-icon name="inbox" class="h-4 w-4" /> Reclamações sem demanda</a>
    <a href="{{ route('admin.demands.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nova demanda</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input name="q" value="{{ $filters['q'] ?? '' }}" class="input max-w-xs" placeholder="Buscar por código, título, região" aria-label="Buscar">
    <select name="status" class="input w-auto" aria-label="Status"><option value="">Todos os status</option>@foreach(\App\Enums\ComplaintStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="categoria" class="input w-auto" aria-label="Categoria"><option value="">Todas as categorias</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(($filters['categoria'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($demands->isEmpty())
        <x-empty-state class="m-4 border-0" icon="layers" title="Nenhuma demanda coletiva" description="Selecione reclamações semelhantes na lista de reclamações e use “Criar demanda coletiva”.">
            <a href="{{ route('admin.complaints.index') }}" class="btn-primary">Ir para reclamações</a>
        </x-empty-state>
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Código</th><th>Título</th><th>Categoria</th><th>Região</th><th class="text-center">Reclamações</th><th class="text-center">Afetados</th><th>Prioridade</th><th>Status</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($demands as $d)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs font-semibold"><a class="text-brand-700 hover:underline" href="{{ route('admin.demands.show', $d) }}">{{ $d->code }}</a></td>
                            <td class="max-w-xs"><a class="line-clamp-1 font-semibold hover:text-brand-700" href="{{ route('admin.demands.show', $d) }}">{{ $d->title }}</a></td>
                            <td class="whitespace-nowrap text-xs">{{ $d->category->name }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $d->region ?: '-' }}</td>
                            <td class="text-center font-semibold">{{ $d->complaints_count }}</td>
                            <td class="text-center">{{ $d->affected_residents }}</td>
                            <td><x-badge :tone="$d->priority->tone()">{{ $d->priority->label() }}</x-badge></td>
                            <td><x-status-badge :status="$d->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $demands->links() }}</div>
    @endif
</div>
@endsection

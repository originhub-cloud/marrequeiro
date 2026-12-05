@extends('layouts.admin', ['title' => 'Mural e resultados'])

@section('content')
<x-admin.header title="Mural e resultados" description="Nenhuma reclamação aparece no mural automaticamente: toda publicação é criada e revisada pela equipe.">
    <a href="{{ route('admin.community.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nova publicação</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input name="q" value="{{ $filters['q'] ?? '' }}" class="input max-w-xs" placeholder="Buscar por título" aria-label="Buscar">
    <select name="situacao" class="input w-auto" aria-label="Situação">
        <option value="">Todas</option>
        <option value="publicadas" @selected(($filters['situacao'] ?? '') === 'publicadas')>Publicadas</option>
        <option value="rascunhos" @selected(($filters['situacao'] ?? '') === 'rascunhos')>Rascunhos</option>
        <option value="resultados" @selected(($filters['situacao'] ?? '') === 'resultados')>Com solução registrada</option>
    </select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($posts->isEmpty())
        <x-empty-state class="m-4 border-0" icon="megaphone" title="Nenhuma publicação" description="Abra uma reclamação ou demanda coletiva e use “Publicar no mural”." />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Título</th><th>Categoria</th><th>Região</th><th>Status</th><th>Solução</th><th class="text-center">Apoios</th><th>Situação</th><th></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($posts as $p)
                        <tr>
                            <td class="max-w-xs"><a href="{{ route('admin.community.edit', $p) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $p->title }}</a></td>
                            <td class="whitespace-nowrap text-xs">{{ $p->category->name }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $p->region ?: '-' }}</td>
                            <td><x-status-badge :status="$p->status" /></td>
                            <td><x-badge :tone="$p->solution_stage->tone()" :dot="false">{{ \Illuminate\Support\Str::before($p->solution_stage->label(), ' pel') }}</x-badge></td>
                            <td class="text-center font-semibold">{{ $p->supports_count }}</td>
                            <td>@if($p->is_published)<x-badge tone="green">Publicada</x-badge>@else<x-badge tone="gray">Rascunho</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-right">
                                @if($p->is_published)<a href="{{ route('community.show', $p) }}" target="_blank" class="btn-ghost btn-sm" title="Ver no site"><x-icon name="external" class="h-4 w-4" /></a>@endif
                                <a href="{{ route('admin.community.edit', $p) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $posts->links() }}</div>
    @endif
</div>
@endsection

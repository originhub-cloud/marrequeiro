@extends('layouts.admin', ['title' => 'Notícias'])

@section('content')
<x-admin.header title="Notícias" description="Comunicados, avanços e resultados publicados no site.">
    <a href="{{ route('admin.news.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nova notícia</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Buscar pelo título…" aria-label="Buscar">
    <select name="status" class="input w-auto" aria-label="Status"><option value="">Todas</option><option value="published" @selected($status === 'published')>Publicadas</option><option value="draft" @selected($status === 'draft')>Rascunhos</option></select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($items->isEmpty())
        <x-empty-state class="m-4 border-0" icon="newspaper" title="Nenhuma notícia" description="Publique comunicados e avanços para a comunidade." />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Título</th><th>Status</th><th>Publicação</th><th>Autor</th><th class="text-right">Ações</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($items as $n)
                        <tr>
                            <td class="max-w-md"><a href="{{ route('admin.news.edit', $n) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $n->title }}</a></td>
                            <td>@if($n->isPublished())<x-badge tone="green">Publicada</x-badge>@elseif($n->status === 'published')<x-badge tone="blue">Agendada</x-badge>@else<x-badge tone="gray">Rascunho</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-xs">{{ $n->published_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-xs">{{ $n->author?->name ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if($n->isPublished())<a href="{{ route('news.show', $n) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="external" class="h-4 w-4" /> Ver</a>@endif
                                <a href="{{ route('admin.news.edit', $n) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
                                <x-admin.delete-button :action="route('admin.news.destroy', $n)" label="" confirm="Excluir esta notícia?" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $items->links() }}</div>
    @endif
</div>
@endsection

@extends('layouts.admin', ['title' => 'Categorias'])

@section('content')
<x-admin.header title="Categorias" description="Categorias e subcategorias exibidas no formulário de reclamação. Categorias sensíveis têm acesso restrito e ficam fora dos relatórios automáticos.">
    <a href="{{ route('admin.categories.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nova categoria</a>
</x-admin.header>

@if($categories->isEmpty())
    <x-empty-state icon="tag" title="Nenhuma categoria" description="Cadastre as categorias de problemas da comunidade." />
@else
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Categoria</th><th>Subcategorias</th><th class="text-center">Reclamações</th><th>Situação</th><th class="text-right">Ações</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($categories as $c)
                        <tr class="{{ $c->is_active ? '' : 'opacity-60' }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white" style="background-color: {{ $c->color }}"><x-icon :name="$c->icon" class="h-5 w-5" /></span>
                                    <div><a href="{{ route('admin.categories.edit', $c) }}" class="font-semibold hover:text-brand-700">{{ $c->name }}</a>@if($c->is_sensitive) <x-badge tone="red" :dot="false"><x-icon name="lock" class="h-3 w-3" /> Sensível</x-badge>@endif</div>
                                </div>
                            </td>
                            <td class="max-w-sm text-xs text-muted">{{ $c->subcategories->pluck('name')->join(', ') ?: '-' }}</td>
                            <td class="text-center font-semibold">{{ $c->complaints_count }}</td>
                            <td>@if($c->is_active)<x-badge tone="green">Ativa</x-badge>@else<x-badge tone="gray">Inativa</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('admin.categories.edit', $c) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
                                <x-admin.delete-button :action="route('admin.categories.destroy', $c)" label="" confirm="Excluir esta categoria? Se houver reclamações, ela será apenas desativada." />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

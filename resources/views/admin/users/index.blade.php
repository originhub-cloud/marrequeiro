@extends('layouts.admin', ['title' => 'Usuários'])

@section('content')
<x-admin.header title="Usuários" description="Moradores cadastrados, colaboradores e administradores.">
    <a href="{{ route('admin.roles.index') }}" class="btn-secondary"><x-icon name="key" class="h-4 w-4" /> Perfis e permissões</a>
    <a href="{{ route('admin.users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Novo usuário</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <input name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Nome ou e-mail…" aria-label="Buscar usuário">
    <select name="perfil" class="input w-auto" aria-label="Perfil"><option value="">Todos os perfis</option>@foreach($roles as $r)<option value="{{ $r->slug }}" @selected($role === $r->slug)>{{ $r->name }}</option>@endforeach</select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($users->isEmpty())
        <x-empty-state class="m-4 border-0" icon="users" title="Nenhum usuário encontrado" />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Nome</th><th>Perfil</th><th class="text-center">Reclamações</th><th>Último acesso</th><th>Situação</th><th class="text-right">Ações</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($users as $u)
                        <tr class="{{ $u->is_active ? '' : 'opacity-60' }}">
                            <td><p class="font-semibold">{{ $u->name }}</p><p class="text-xs text-muted">{{ $u->email }}</p></td>
                            <td><x-badge :tone="$u->isAdmin() ? 'purple' : ($u->isStaff() ? 'blue' : 'gray')" :dot="false">{{ $u->role?->name ?? 'Sem perfil' }}</x-badge></td>
                            <td class="text-center">{{ $u->complaints_count }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            <td>@if($u->is_active)<x-badge tone="green">Ativo</x-badge>@else<x-badge tone="gray">Inativo</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-right">
                                @if(! $u->isAdmin() || auth()->user()->isAdmin())
                                    <a href="{{ route('admin.users.edit', $u) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
                                    @unless($u->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="inline" data-confirm="{{ $u->is_active ? 'Desativar este usuário? Ele não conseguirá mais entrar.' : 'Reativar este usuário?' }}">@csrf<button class="btn-ghost btn-sm {{ $u->is_active ? 'text-red-600' : 'text-brand-700' }}">{{ $u->is_active ? 'Desativar' : 'Reativar' }}</button></form>
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $users->links() }}</div>
    @endif
</div>
@endsection

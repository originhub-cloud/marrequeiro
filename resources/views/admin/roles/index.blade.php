@extends('layouts.admin', ['title' => 'Perfis e permissões'])

@section('content')
<x-admin.header title="Perfis e permissões" description="As permissões são verificadas no servidor em cada ação, não apenas ocultando botões." :back="route('admin.users.index')" />

<div class="grid gap-6 xl:grid-cols-3">
    @foreach($roles as $role)
        @php $locked = $role->slug === \App\Models\User::ROLE_ADMIN || ! $role->is_staff || ! auth()->user()->isAdmin(); $has = $role->permissions->pluck('id')->all(); @endphp
        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="card flex flex-col p-5" data-loading>
            @csrf @method('PUT')
            <div class="flex items-start justify-between gap-2">
                <div><h2 class="text-lg font-bold">{{ $role->name }}</h2><p class="text-xs text-muted">{{ $role->users_count }} usuário(s)</p></div>
                <x-badge :tone="$role->is_staff ? 'blue' : 'gray'" :dot="false">{{ $role->is_staff ? 'Equipe' : 'Público' }}</x-badge>
            </div>
            <p class="mt-2 text-sm text-muted">{{ $role->description }}</p>
            @if($role->slug === \App\Models\User::ROLE_ADMIN)
                <p class="mt-3 rounded-xl bg-brand-50 p-3 text-xs text-brand-900">O administrador possui sempre todas as permissões.</p>
            @elseif(! $role->is_staff)
                <p class="mt-3 rounded-xl bg-surface p-3 text-xs">Moradores não acessam o painel. Podem registrar e acompanhar reclamações, apoiar demandas e votar.</p>
            @endif
            @if($role->is_staff)
                <div class="mt-4 space-y-4">
                    @foreach($permissions as $group => $items)
                        <fieldset>
                            <legend class="text-xs font-bold uppercase tracking-wide text-muted">{{ $group }}</legend>
                            <div class="mt-1.5 space-y-1.5">
                                @foreach($items as $p)
                                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" class="checkbox mt-0.5" @checked($role->slug === \App\Models\User::ROLE_ADMIN || in_array($p->id, $has)) @disabled($locked)> {{ $p->name }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            @endif
            @unless($locked)
                <button class="btn-primary mt-5">Salvar permissões</button>
            @endunless
        </form>
    @endforeach
</div>
@endsection

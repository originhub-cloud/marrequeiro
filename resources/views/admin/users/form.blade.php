@extends('layouts.admin', ['title' => $user->exists ? 'Editar usuário' : 'Novo usuário'])

@section('content')
<x-admin.header :title="$user->exists ? $user->name : 'Novo usuário'" :description="$user->exists ? 'Cadastrado em '.$user->created_at->format('d/m/Y') : 'Crie contas para colaboradores e administradores.'" :back="route('admin.users.index')" />

<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    @if($user->exists) @method('PUT') @endif
    <div class="card grid gap-5 p-6 sm:grid-cols-2 xl:col-span-2">
        <x-field class="sm:col-span-2" name="name" label="Nome completo" :value="$user->name" required maxlength="255" autocomplete="off" />
        <x-field name="email" label="E-mail" type="email" :value="$user->email" required maxlength="255" autocomplete="off" />
        <x-field name="phone" label="Telefone" type="tel" :value="$user->phone" maxlength="30" />
        <x-field name="password" :label="$user->exists ? 'Nova senha (opcional)' : 'Senha provisória'" type="password" :required="! $user->exists" autocomplete="new-password" hint="Mínimo de 8 caracteres, com letras e números." />
        <x-field name="password_confirmation" label="Confirme a senha" type="password" :required="! $user->exists" autocomplete="new-password" />
    </div>
    <div class="space-y-6">
        <section class="card space-y-4 p-5">
            <h2 class="font-bold">Acesso</h2>
            <x-field name="role_id" label="Perfil" type="select" :options="$roles->pluck('name', 'id')" :value="$user->role_id" required :disabled="$user->exists && $user->is(auth()->user())" />
            @if($user->exists && $user->is(auth()->user()))<input type="hidden" name="role_id" value="{{ $user->role_id }}"><p class="hint">Você não pode alterar o seu próprio perfil.</p>@endif
            <ul class="space-y-1 text-xs text-muted">
                @foreach($roles as $r)<li><span class="font-semibold text-ink">{{ $r->name }}:</span> {{ $r->description }}</li>@endforeach
            </ul>
            @unless($user->exists && $user->is(auth()->user()))
                <x-field name="is_active" type="checkbox" label="Conta ativa" :value="$user->is_active" />
            @else
                <input type="hidden" name="is_active" value="1">
            @endunless
        </section>
        <button class="btn-primary w-full">{{ $user->exists ? 'Salvar alterações' : 'Criar usuário' }}</button>
    </div>
</form>
@endsection

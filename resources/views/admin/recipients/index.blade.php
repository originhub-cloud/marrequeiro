@extends('layouts.admin', ['title' => 'Destinatários'])

@section('content')
<x-admin.header title="Destinatários" description="Órgãos e representantes que recebem os encaminhamentos. As categorias definem a competência de cada um nos relatórios por órgão.">
    <a href="{{ route('admin.recipients.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Novo destinatário</a>
</x-admin.header>

<form method="GET" class="mb-4"><input name="q" value="{{ $q }}" class="input max-w-sm" placeholder="Buscar destinatário…" aria-label="Buscar destinatário"></form>

@if($recipients->isEmpty())
    <x-empty-state icon="building" title="Nenhum destinatário cadastrado" description="Cadastre a Prefeitura, secretarias, vereador, rádio local e outros órgãos com seus contatos reais.">
        <a href="{{ route('admin.recipients.create') }}" class="btn-primary">Cadastrar destinatário</a>
    </x-empty-state>
@else
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($recipients as $r)
            <article class="card flex flex-col p-5 {{ $r->is_active ? '' : 'opacity-60' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0"><h2 class="font-bold">{{ $r->name }}</h2></div>
                    @if($r->is_active)<x-badge tone="green">Ativo</x-badge>@else<x-badge tone="gray">Inativo</x-badge>@endif
                </div>
                <dl class="mt-3 space-y-1 text-sm">
                    @if($r->email)<div class="flex gap-2 break-all"><x-icon name="mail" class="h-4 w-4 shrink-0 text-muted" />{{ $r->email }}</div>@endif
                    @if($r->phone)<div class="flex gap-2"><x-icon name="phone" class="h-4 w-4 text-muted" />WhatsApp: {{ $r->phone }}</div>@endif
                </dl>
                <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                    <span class="text-xs text-muted">{{ $r->forwarding_batches_count }} encaminhamento(s)</span>
                    <div class="flex gap-1">
                        <a href="{{ route('admin.recipients.edit', $r) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
                        <x-admin.delete-button :action="route('admin.recipients.destroy', $r)" label="" confirm="Excluir este destinatário? Se houver encaminhamentos, ele será apenas desativado." />
                    </div>
                </div>
            </article>
        @endforeach
    </div>
    <div class="mt-6">{{ $recipients->links() }}</div>
@endif
@endsection

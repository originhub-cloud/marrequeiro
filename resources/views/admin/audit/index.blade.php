@extends('layouts.admin', ['title' => 'Auditoria'])

@section('content')
<x-admin.header title="Auditoria" description="Registro das ações administrativas: quem fez, o quê e quando. Dados pessoais não são gravados em claro." />

<form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
    <input name="q" value="{{ $filters['q'] ?? '' }}" class="input lg:col-span-2" placeholder="Buscar na descrição…" aria-label="Buscar">
    <select name="usuario" class="input" aria-label="Usuário"><option value="">Todos os usuários</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(($filters['usuario'] ?? '') == $u->id)>{{ $u->name }}</option>@endforeach</select>
    <select name="acao" class="input" aria-label="Tipo de ação"><option value="">Todas as ações</option>@foreach($actions as $a)<option value="{{ $a }}" @selected(($filters['acao'] ?? '') === $a)>{{ $a }}</option>@endforeach</select>
    <input type="date" name="de" value="{{ $filters['de'] ?? '' }}" class="input" aria-label="De">
    <div class="flex gap-2"><input type="date" name="ate" value="{{ $filters['ate'] ?? '' }}" class="input" aria-label="Até"><button class="btn-secondary" aria-label="Filtrar"><x-icon name="filter" class="h-4 w-4" /></button></div>
</form>

<div class="card overflow-hidden">
    @if($logs->isEmpty())
        <x-empty-state class="m-4 border-0" icon="history" title="Nenhum registro encontrado" />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Data</th><th>Usuário</th><th>Ação</th><th>Descrição</th><th>IP</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($logs as $log)
                        <tr x-data="{ open: false }">
                            <td class="whitespace-nowrap text-xs">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="text-sm">{{ $log->user?->name ?? 'Sistema' }}</td>
                            <td><code class="rounded bg-surface px-1.5 py-0.5 text-xs">{{ $log->action }}</code></td>
                            <td class="max-w-lg text-sm">
                                {{ $log->description }}
                                @if($log->old_values || $log->new_values)
                                    <button type="button" class="ml-1 text-xs font-semibold text-brand-700" @click="open = !open" :aria-expanded="open">detalhes</button>
                                    <div x-show="open" x-cloak class="mt-2 grid gap-2 text-xs sm:grid-cols-2">
                                        <pre class="overflow-x-auto rounded-lg bg-red-50 p-2">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        <pre class="overflow-x-auto rounded-lg bg-green-50 p-2">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap font-mono text-xs text-muted">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $logs->links() }}</div>
    @endif
</div>
@endsection

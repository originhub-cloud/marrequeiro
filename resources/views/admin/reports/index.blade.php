@extends('layouts.admin', ['title' => 'Relatórios'])

@section('content')
<x-admin.header title="Relatórios" description="Relatórios consolidados das demandas. Rascunhos semanais são gerados automaticamente; nada é enviado sem confirmação da equipe.">
    <a href="{{ route('admin.reports.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Gerar relatório</a>
</x-admin.header>

<div class="card overflow-hidden">
    @if($reports->isEmpty())
        <x-empty-state class="m-4 border-0" icon="file" title="Nenhum relatório gerado" description="Gere manualmente ou aguarde a geração automática semanal (configurável em Configurações)." />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Número</th><th>Título</th><th>Período</th><th>Destinatário</th><th class="text-center">Reclamações</th><th>Origem</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($reports as $r)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs font-semibold"><a href="{{ route('admin.reports.show', $r) }}" class="text-brand-700 hover:underline">{{ $r->number }}</a></td>
                            <td class="max-w-xs"><a href="{{ route('admin.reports.show', $r) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $r->title }}</a>@if($r->is_restricted)<x-badge tone="red" :dot="false" class="mt-1"><x-icon name="lock" class="h-3 w-3" /> Restrito</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-xs">{{ $r->periodLabel() }}</td>
                            <td class="text-xs">{{ $r->recipient?->name ?? 'Geral' }}</td>
                            <td class="text-center font-semibold">{{ $r->complaints_count }}</td>
                            <td class="text-xs">{{ $r->type === 'weekly' && ! $r->generated_by ? 'Automático' : ($r->generator?->name ?? '-') }}</td>
                            <td><x-badge :tone="$r->status->tone()">{{ $r->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap text-right">
                                @if(! $r->isDraft() && $r->file_path)<a href="{{ route('admin.reports.download', $r) }}" class="btn-ghost btn-sm" title="Baixar PDF"><x-icon name="download" class="h-4 w-4" /></a>@endif
                                <a href="{{ route('admin.reports.show', $r) }}" class="btn-secondary btn-sm">{{ $r->isDraft() ? 'Revisar' : 'Abrir' }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $reports->links() }}</div>
    @endif
</div>
@endsection

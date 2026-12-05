@extends('layouts.admin', ['title' => 'Encaminhamentos'])

@section('content')
<x-admin.header title="Encaminhamentos" description="Registro de tudo o que foi (ou será) enviado aos destinatários. Gerar um PDF nunca marca um envio automaticamente.">
    <a href="{{ route('admin.forwardings.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Novo encaminhamento</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <select name="status" class="input w-auto" aria-label="Status"><option value="">Todos os status</option>@foreach(\App\Enums\ForwardingStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="destinatario" class="input w-auto" aria-label="Destinatário"><option value="">Todos os destinatários</option>@foreach($recipients as $r)<option value="{{ $r->id }}" @selected(($filters['destinatario'] ?? '') == $r->id)>{{ $r->name }}</option>@endforeach</select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($batches->isEmpty())
        <x-empty-state class="m-4 border-0" icon="send" title="Nenhum encaminhamento" description="Crie a partir de um relatório finalizado, de uma demanda coletiva ou informando protocolos." />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Número</th><th>Destinatário</th><th>Assunto</th><th class="text-center">Reclamações</th><th>Envio</th><th>Prazo</th><th>Status</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($batches as $b)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs font-semibold"><a href="{{ route('admin.forwardings.show', $b) }}" class="text-brand-700 hover:underline">{{ $b->number }}</a></td>
                            <td class="text-sm font-semibold">{{ $b->recipient->name }}</td>
                            <td class="max-w-xs"><span class="line-clamp-1 text-sm">{{ $b->subject }}</span></td>
                            <td class="text-center font-semibold">{{ $b->complaints_count }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $b->sent_at?->format('d/m/Y') ?? '-' }}{{ $b->channel ? ' · '.$b->channel->label() : '' }}</td>
                            <td class="whitespace-nowrap text-xs {{ $b->response_due_on && $b->response_due_on->isPast() && ! in_array($b->status->value, ['answered', 'closed']) ? 'font-semibold text-red-600' : '' }}">{{ $b->response_due_on?->format('d/m/Y') ?? '-' }}</td>
                            <td><x-status-badge :status="$b->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $batches->links() }}</div>
    @endif
</div>
@endsection

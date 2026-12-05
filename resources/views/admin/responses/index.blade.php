@extends('layouts.admin', ['title' => 'Central de respostas'])

@section('content')
<x-admin.header title="Central de respostas" description="Respostas dos órgãos e representantes às demandas encaminhadas.">
    <a href="{{ route('admin.responses.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Registrar resposta</a>
</x-admin.header>

<form method="GET" class="card mb-4 flex flex-wrap gap-3 p-4">
    <select name="classificacao" class="input w-auto" aria-label="Classificação"><option value="">Todas as classificações</option>@foreach(\App\Enums\ResponseClassification::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['classificacao'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
    <select name="destinatario" class="input w-auto" aria-label="Destinatário"><option value="">Todos os destinatários</option>@foreach($recipients as $r)<option value="{{ $r->id }}" @selected(($filters['destinatario'] ?? '') == $r->id)>{{ $r->name }}</option>@endforeach</select>
    <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
</form>

<div class="card overflow-hidden">
    @if($responses->isEmpty())
        <x-empty-state class="m-4 border-0" icon="message" title="Nenhuma resposta registrada" description="Quando um órgão responder a um encaminhamento, registre a resposta aqui." />
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Demanda</th><th>Destinatário</th><th>Encaminhamento</th><th>Resposta</th><th>Classificação</th><th>Pública</th><th>Registrado por</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($responses as $r)
                        <tr>
                            <td class="max-w-[220px] text-sm"><a href="{{ route('admin.responses.show', $r) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $r->collectiveDemand?->code ?? $r->complaint?->protocol ?? $r->forwardingBatch?->subject ?? 'Ver resposta' }}</a></td>
                            <td class="text-sm">{{ $r->recipient->name }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $r->forwardingBatch ? $r->forwardingBatch->number.' · '.($r->forwardingBatch->sent_at?->format('d/m/Y') ?? 'não enviado') : '-' }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $r->received_at->format('d/m/Y') }}</td>
                            <td><x-badge :tone="$r->classification->tone()">{{ $r->classification->label() }}</x-badge></td>
                            <td>@if($r->is_public)<x-badge tone="green" :dot="false">Sim</x-badge>@else<x-badge tone="gray" :dot="false">Não</x-badge>@endif</td>
                            <td class="text-xs">{{ $r->registrar?->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line p-4">{{ $responses->links() }}</div>
    @endif
</div>
@endsection

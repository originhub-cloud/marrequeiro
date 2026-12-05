@extends('layouts.admin', ['title' => $batch->number])

@section('content')
<x-admin.header :title="$batch->subject" :description="$batch->number.' · '.$batch->recipient->name" :back="route('admin.forwardings.index')">
    @can('responses.manage')
        <a href="{{ route('admin.responses.create', ['forwarding' => $batch->id]) }}" class="btn-secondary"><x-icon name="message" class="h-4 w-4" /> Registrar resposta</a>
    @endcan
    @can('reports.manage')
        @if($batch->public_accountability_at)
            <a href="{{ route('accountability.index') }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="h-4 w-4" /> Ver na Prestação de contas</a>
            <form method="POST" action="{{ route('admin.accountability.toggle', $batch) }}" data-confirm="Retirar este relatório da página Prestação de contas?">@csrf
                <button class="btn-ghost"><x-icon name="eye-off" class="h-4 w-4" /> Retirar</button>
            </form>
        @elseif($batch->canBePublic())
            <form method="POST" action="{{ route('admin.accountability.toggle', $batch) }}" data-confirm="Prestar contas: o relatório enviado para {{ $batch->recipient->name }} ficará disponível para download em /prestacao-contas. Confirmar?">@csrf
                <button class="btn-green"><x-icon name="megaphone" class="h-4 w-4" /> Prestar contas</button>
            </form>
        @else
            <span class="max-w-xs text-xs text-muted">
                Prestar contas:
                @if(! $batch->report) vincule o relatório enviado (abaixo).
                @elseif($batch->report->is_restricted) relatório restrito não pode ser publicado.
                @elseif($batch->report->isDraft() || ! $batch->report->file_path) finalize o relatório.
                @else marque o encaminhamento como enviado.
                @endif
            </span>
        @endif
    @endcan
    @if(in_array($batch->status->value, ['preparing', 'ready']))
        <x-admin.delete-button :action="route('admin.forwardings.destroy', $batch)" :small="false" confirm="Excluir este encaminhamento (ainda não enviado)?" />
    @endif
</x-admin.header>

@if(! $batch->report)
    @can('forwardings.manage')
        <form method="POST" action="{{ route('admin.forwardings.attach-report', $batch) }}" class="card mb-6 flex flex-col gap-3 p-4 sm:flex-row sm:items-end">@csrf
            <div class="flex-1">
                <label for="report_id" class="label">Relatório enviado neste encaminhamento</label>
                @if($reports->isEmpty())
                    <p class="text-sm text-muted">Nenhum relatório finalizado. Finalize um relatório em <a class="font-semibold text-brand-700 underline" href="{{ route('admin.reports.index') }}">Relatórios</a> para vinculá-lo aqui.</p>
                @else
                    <select id="report_id" name="report_id" class="input" required>
                        <option value="">Selecione…</option>
                        @foreach($reports as $r)<option value="{{ $r->id }}">{{ $r->number }} · {{ \Illuminate\Support\Str::limit($r->title, 60) }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted">Necessário para prestar contas. Só relatórios finalizados aparecem aqui.</p>
                @endif
            </div>
            @if($reports->isNotEmpty())<button class="btn-primary"><x-icon name="file" class="h-4 w-4" /> Vincular relatório</button>@endif
        </form>
    @endcan
@endif

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <section class="card p-6">
            <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$batch->status" />@if($batch->report)<a href="{{ route('admin.reports.show', $batch->report) }}"><x-badge tone="gray" :dot="false"><x-icon name="file" class="h-3 w-3" /> {{ $batch->report->number }}</x-badge></a>@endif</div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Destinatário</dt><dd class="font-semibold">{{ $batch->recipient->name }}</dd>@if($batch->recipient->email)<dd class="text-xs text-muted">{{ $batch->recipient->email }}</dd>@endif</div>
                <div><dt class="text-muted">Data de envio</dt><dd class="font-semibold">{{ $batch->sent_at?->format('d/m/Y H:i') ?? 'Não enviado' }}</dd></div>
                <div><dt class="text-muted">Meio de envio</dt><dd class="font-semibold">{{ $batch->channel?->label() ?? '-' }}</dd></div>
                <div><dt class="text-muted">Responsável pelo envio</dt><dd class="font-semibold">{{ $batch->sender?->name ?? '-' }}</dd></div>
                <div><dt class="text-muted">Protocolo no órgão</dt><dd class="font-semibold">{{ $batch->external_protocol ?: '-' }}</dd></div>
                <div><dt class="text-muted">Prazo de resposta</dt><dd class="font-semibold {{ $batch->response_due_on?->isPast() && ! in_array($batch->status->value, ['answered', 'closed']) ? 'text-red-600' : '' }}">{{ $batch->response_due_on?->format('d/m/Y') ?? '-' }}</dd></div>
            </dl>
            @if($batch->notes)<p class="mt-5 whitespace-pre-line text-sm">{{ $batch->notes }}</p>@endif
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-5 py-4"><h2 class="font-bold">Demandas vinculadas ({{ $complaints->count() }} reclamações{{ $demands->isNotEmpty() ? ', '.$demands->count().' demanda(s) coletiva(s)' : '' }})</h2></div>
            @if($demands->isNotEmpty())
                <div class="flex flex-wrap gap-2 border-b border-line px-5 py-3">@foreach($demands as $d)<a href="{{ route('admin.demands.show', $d) }}"><x-badge tone="purple">{{ $d->code }} · {{ \Illuminate\Support\Str::limit($d->title, 40) }}</x-badge></a>@endforeach</div>
            @endif
            <ul class="divide-y divide-line">
                @foreach($complaints as $c)
                    <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm"><a href="{{ route('admin.complaints.show', $c) }}" class="min-w-0 hover:text-brand-700"><span class="font-mono text-xs">{{ $c->protocol }}</span> · <span class="font-semibold">{{ $c->title }}</span></a><x-status-badge :status="$c->status" /></li>
                @endforeach
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="font-bold">Comprovantes e documentos</h2>
            @if($batch->documents->isEmpty())
                <p class="mt-2 text-sm text-muted">Nenhum comprovante anexado. Anexe ao marcar como enviado ou em qualquer atualização de status.</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($batch->documents as $doc)
                        <li class="flex items-center justify-between gap-3 rounded-xl border border-line p-3 text-sm"><span class="flex items-center gap-2"><x-icon name="paperclip" class="h-4 w-4 text-muted" /> {{ $doc->original_name }} <span class="text-xs text-muted">({{ $doc->humanSize() }})</span></span><a href="{{ route('admin.documents.show', $doc) }}" class="btn-ghost btn-sm"><x-icon name="download" class="h-4 w-4" /> Baixar</a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if($batch->responses->isNotEmpty())
            <section class="card p-6">
                <h2 class="font-bold">Respostas recebidas</h2>
                @foreach($batch->responses as $r)
                    <a href="{{ route('admin.responses.show', $r) }}" class="mt-3 block rounded-xl border border-line p-3 hover:bg-surface"><div class="flex items-center justify-between gap-2"><span class="text-sm font-semibold">{{ $r->received_at->format('d/m/Y') }}</span><x-badge :tone="$r->classification->tone()">{{ $r->classification->label() }}</x-badge></div><p class="mt-1 line-clamp-2 text-sm text-muted">{{ $r->content }}</p></a>
                @endforeach
            </section>
        @endif

        <section class="card p-6"><h2 class="font-bold">Histórico do encaminhamento</h2>
            <ol class="mt-4 space-y-3 border-l-2 border-brand-100 pl-5">
                @foreach($batch->histories->sortByDesc('id') as $h)
                    <li class="text-sm"><x-status-badge :status="$h->to_status" /> <span class="text-xs text-muted">{{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->user?->name ?? 'Sistema' }}</span>@if($h->note)<p class="mt-1">{{ $h->note }}</p>@endif</li>
                @endforeach
            </ol>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="card p-5" x-data="{ s: '{{ $batch->status->value }}' }">
            <h2 class="font-bold">Atualizar status</h2>
            <form method="POST" action="{{ route('admin.forwardings.status', $batch) }}" enctype="multipart/form-data" class="mt-3 space-y-3" data-loading>
                @csrf
                <select name="status" x-model="s" class="input" aria-label="Status">@foreach(\App\Enums\ForwardingStatus::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                <div x-show="s === 'sent'" x-cloak class="space-y-3 rounded-xl bg-indigo-50 p-3">
                    <p class="text-xs font-semibold text-indigo-900">Confirme os dados do envio efetivamente realizado:</p>
                    <x-field name="channel" label="Meio de envio" type="select" :options="\App\Enums\ForwardingChannel::options()" :value="$batch->channel?->value" />
                    <x-field name="sent_at" label="Data e hora do envio" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                    <x-field name="external_protocol" label="Nº de protocolo no órgão (se houver)" :value="$batch->external_protocol" />
                </div>
                <textarea name="note" rows="2" class="input" placeholder="Observação" aria-label="Observação" maxlength="2000"></textarea>
                <div><label for="receipts" class="label">Comprovantes (PDF/imagem)</label><input id="receipts" type="file" name="receipts[]" multiple accept="application/pdf,image/jpeg,image/png,image/webp" class="input py-2"></div>
                <button class="btn-primary w-full">Salvar</button>
            </form>
            <p class="mt-3 text-xs text-muted">Ao marcar como “Enviado”, as reclamações vinculadas passam para “Encaminhada”. Em “Recebimento confirmado”, passam para “Aguardando resposta”.</p>
        </section>
    </aside>
</div>
@endsection

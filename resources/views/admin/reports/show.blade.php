@extends('layouts.admin', ['title' => $report->number])

@section('content')
@php $s = $report->stats ?? []; $draft = $report->isDraft(); @endphp
<x-admin.header :title="$report->title" :description="$report->number.' · '.$report->periodLabel().' · '.($report->recipient?->name ?? 'Relatório geral')" :back="route('admin.reports.index')">
    <a href="{{ route('admin.reports.pdf', $report) }}" target="_blank" class="btn-secondary"><x-icon name="eye" class="h-4 w-4" /> Pré-visualizar PDF</a>
    @if($draft)
        <form method="POST" action="{{ route('admin.reports.finalize', $report) }}" data-confirm="Finalizar o relatório? Depois disso o conteúdo não poderá ser alterado." data-loading>@csrf<button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Finalizar</button></form>
        <x-admin.delete-button :action="route('admin.reports.destroy', $report)" :small="false" confirm="Excluir este rascunho?" />
    @elseif($report->file_path)
        <a href="{{ route('admin.reports.download', $report) }}" class="btn-primary"><x-icon name="download" class="h-4 w-4" /> Baixar PDF</a>
    @endif
</x-admin.header>

<div class="mb-6 flex flex-wrap gap-2">
    <x-badge :tone="$report->status->tone()">{{ $report->status->label() }}</x-badge>
    @if($report->is_restricted)<x-badge tone="red"><x-icon name="lock" class="h-3 w-3" /> Versão restrita com identificação</x-badge>@endif
    <x-badge tone="gray" :dot="false">{{ $report->type === 'weekly' ? 'Semanal' : 'Manual' }}</x-badge>
    @if($report->finalized_at)<span class="text-xs text-muted">Finalizado por {{ $report->finalizer?->name }} em {{ $report->finalized_at->format('d/m/Y H:i') }}</span>@endif
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-stat-card label="Reclamações" :value="$s['total'] ?? 0" icon="inbox" />
    <x-stat-card label="Prioritárias" :value="count($s['priority'] ?? [])" icon="alert" tone="red" />
    <x-stat-card label="Problemas recorrentes" :value="count($s['recurring'] ?? [])" icon="refresh" tone="amber" />
    <x-stat-card label="Sem solução" :value="$s['unresolved'] ?? 0" icon="clock" tone="indigo" />
</div>

<form method="POST" action="{{ route('admin.reports.update', $report) }}" class="mt-6 grid gap-6 xl:grid-cols-3" data-loading>
    @csrf @method('PUT')
    <div class="space-y-6 xl:col-span-2">
        <section class="card space-y-5 p-6">
            <h2 class="font-bold">Conteúdo do relatório</h2>
            <x-field name="title" label="Título" :value="$report->title" required :disabled="! $draft" />
            <x-field name="executive_summary" label="Resumo executivo" type="textarea" rows="5" :value="$report->executive_summary" :disabled="! $draft" />
            <x-field name="conclusion" label="Conclusão: principais problemas identificados" type="textarea" rows="4" :value="$report->conclusion" :disabled="! $draft" />
            <x-field name="expected_actions" label="Providências esperadas" type="textarea" rows="3" :value="$report->expected_actions" :disabled="! $draft" />
            @if($draft)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="regenerate_texts" value="1" class="checkbox"> Regerar resumo e conclusão automaticamente a partir dos dados</label>@endif
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-5 py-4"><h2 class="font-bold">Reclamações incluídas ({{ $complaints->count() }})</h2><p class="text-xs text-muted">Desmarque para remover. “Evidências” inclui as fotos <strong>autorizadas</strong> da reclamação no PDF.</p></div>
            @if($complaints->isEmpty())
                <p class="p-6 text-sm text-muted">Nenhuma reclamação no período/critérios selecionados.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>Incluir</th><th>Evidências</th><th>Protocolo</th><th>Título</th><th>Categoria</th><th>Data</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach($complaints as $c)
                                @php $authorized = $c->attachments->count(); @endphp
                                <tr>
                                    <td><input type="checkbox" name="included[]" value="{{ $c->id }}" checked class="checkbox" @disabled(! $draft) aria-label="Incluir {{ $c->protocol }}"></td>
                                    <td><label class="flex items-center gap-1.5 text-xs"><input type="checkbox" name="evidence[]" value="{{ $c->id }}" class="checkbox" @checked($c->pivot->include_evidence) @disabled(! $draft || ! $authorized)> {{ $authorized }} foto(s)</label></td>
                                    <td class="whitespace-nowrap font-mono text-xs"><a href="{{ route('admin.complaints.show', $c) }}" target="_blank" class="text-brand-700 hover:underline">{{ $c->protocol }}</a></td>
                                    <td class="max-w-xs"><span class="line-clamp-1 font-semibold">{{ $c->title }}</span>@if($c->is_sensitive)<x-badge tone="red" :dot="false">Sensível</x-badge>@endif</td>
                                    <td class="text-xs">{{ $c->category->name }}</td>
                                    <td class="whitespace-nowrap text-xs">{{ $c->created_at->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($draft)
                <div class="border-t border-line bg-surface p-5">
                    <label for="add_protocols" class="label">Adicionar demandas por protocolo</label>
                    <input id="add_protocols" name="add_protocols" class="input font-mono" placeholder="01-12-26, 02-12-26">
                </div>
            @endif
        </section>
    </div>

    <aside class="space-y-6">
        @if($draft)
            <div class="card p-5">
                <button class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Salvar revisão</button>
                <p class="mt-3 text-xs text-muted">Após salvar, use “Pré-visualizar PDF” para conferir o documento.</p>
            </div>
            @can('reports.restricted')
                <div class="card p-5" x-data="{ r: {{ $report->is_restricted ? 'true' : 'false' }} }">
                    <h2 class="flex items-center gap-2 font-bold"><x-icon name="lock" class="h-4 w-4 text-red-600" /> Versão restrita</h2>
                    <p class="mt-1 text-xs text-muted">Inclui nome e contato dos reclamantes identificados. Use somente quando houver necessidade legal e autorização adequada. O acesso é auditado.</p>
                    <label class="mt-3 flex items-center gap-2 text-sm"><input type="hidden" name="is_restricted" value="0"><input type="checkbox" name="is_restricted" value="1" x-model="r" class="checkbox"> Gerar versão restrita</label>
                    <div x-show="r" x-cloak class="mt-3"><x-field name="restricted_justification" label="Base legal / justificativa" type="textarea" rows="3" :value="$report->restricted_justification" /></div>
                </div>
            @endcan
        @endif

        <div class="card p-5">
            <h2 class="font-bold">Categorias mais frequentes</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse(array_slice($s['by_category'] ?? [], 0, 6, true) as $name => $n)
                    <li class="flex justify-between"><span>{{ $name }}</span><span class="font-semibold">{{ $n }}</span></li>
                @empty
                    <li class="text-muted">-</li>
                @endforelse
            </ul>
        </div>
    </aside>
</form>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <div class="xl:col-span-2"></div>
    <aside class="space-y-6">
        @unless($draft)
            @can('forwardings.manage')
                <div class="card p-5">
                    <h2 class="font-bold">Encaminhar</h2>
                    <p class="mt-1 text-xs text-muted">Cria um encaminhamento em “Preparando”. O envio só é marcado quando confirmado manualmente.</p>
                    <form method="POST" action="{{ route('admin.reports.forward', $report) }}" class="mt-3 space-y-2">@csrf
                        <fieldset class="max-h-56 space-y-1 overflow-y-auto rounded-xl border border-line p-2">
                            <legend class="sr-only">Destinatários</legend>
                            @foreach($recipients as $r)
                                <label class="flex min-h-[40px] cursor-pointer items-center gap-2 rounded-lg px-2 text-sm hover:bg-surface">
                                    <input type="checkbox" name="recipient_ids[]" value="{{ $r->id }}" class="checkbox" @checked($report->recipient_id === $r->id)> {{ $r->name }}
                                </label>
                            @endforeach
                        </fieldset>
                        @error('recipient_ids')<p class="error">{{ $message }}</p>@enderror
                        <p class="text-xs text-muted">Marque um ou mais destinatários: cada um recebe o seu encaminhamento.</p>
                        <button class="btn-secondary w-full"><x-icon name="send" class="h-4 w-4" /> Criar encaminhamento</button>
                    </form>
                    @foreach($report->forwardingBatches as $fb)
                        <a href="{{ route('admin.forwardings.show', $fb) }}" class="mt-3 flex items-center justify-between text-sm hover:text-brand-700"><span>{{ $fb->number }} · {{ $fb->recipient->name }}</span><x-status-badge :status="$fb->status" /></a>
                    @endforeach
                </div>
            @endcan
        @endunless
    </aside>
</div>
@endsection

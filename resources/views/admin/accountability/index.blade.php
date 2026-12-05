@extends('layouts.admin', ['title' => 'Prestação de contas'])

@section('content')
<x-admin.header title="Prestação de contas" description="Relatórios já enviados aos destinatários. Publique os que devem ficar disponíveis para download na página pública Prestação de contas.">
    <a href="{{ route('accountability.index') }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="h-4 w-4" /> Ver página pública</a>
</x-admin.header>

@if($batches->isEmpty())
    <x-empty-state icon="file" title="Nenhum relatório enviado ainda" description="Crie um encaminhamento com um relatório finalizado e marque-o como enviado. Ele aparecerá aqui.">
        @can('forwardings.manage')<a href="{{ route('admin.forwardings.create') }}" class="btn-primary">Novo encaminhamento</a>@endcan
    </x-empty-state>
@else
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($batches as $b)
            @php $public = (bool) $b->public_accountability_at; $eligible = $b->canBePublic(); @endphp
            <article class="card flex flex-col overflow-hidden {{ $public ? 'ring-2 ring-leaf-500' : '' }}">
                <div class="flex items-start justify-between gap-3 border-b border-line p-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="file" /></span>
                        <a href="{{ route('admin.forwardings.show', $b) }}" class="line-clamp-2 text-sm font-semibold hover:text-brand-700">{{ $b->report->title }}</a>
                    </div>
                    @if($public)<x-badge tone="green">No site</x-badge>@else<x-badge tone="gray">Não publicado</x-badge>@endif
                </div>
                <dl class="flex-1 space-y-3 p-5 text-sm">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Enviado para</dt><dd class="mt-0.5 font-bold">{{ $b->recipient->name }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-muted">Data do envio</dt><dd class="mt-0.5 font-bold">{{ $b->sent_at?->format('d/m/Y') ?? '-' }}</dd></div>
                </dl>
                <div class="grid gap-2 p-5 pt-0">
                    @if($b->report->file_path)
                        <a href="{{ route('admin.reports.download', $b->report) }}" class="btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4" /> Baixar relatório</a>
                    @endif
                    @if($public || $eligible)
                        <form method="POST" action="{{ route('admin.accountability.toggle', $b) }}" @unless($public) data-confirm="O PDF ficará disponível para qualquer pessoa no site. Publicar?" @endunless>@csrf
                            <button class="{{ $public ? 'btn-ghost' : 'btn-green' }} btn-sm w-full"><x-icon :name="$public ? 'eye-off' : 'megaphone'" class="h-4 w-4" /> {{ $public ? 'Retirar do site' : 'Publicar na Prestação de contas' }}</button>
                        </form>
                    @else
                        <p class="rounded-xl bg-surface p-2 text-center text-xs text-muted">
                            {{ $b->report->is_restricted ? 'Relatório restrito (com identificação): não pode ser publicado.' : 'Finalize o relatório para poder publicá-lo.' }}
                        </p>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    <div class="mt-6">{{ $batches->links() }}</div>
@endif
@endsection

@extends('layouts.admin', ['title' => 'Dashboard'])

@push('head') @vite('resources/js/charts.js') @endpush

@section('content')
<x-admin.header title="Dashboard" description="Visão geral das demandas da comunidade{{ $from ? ', desde '.$from->format('d/m/Y') : '' }}{{ $to ? ' até '.$to->format('d/m/Y') : '' }}.">
    <form method="GET" class="flex flex-wrap items-end gap-2" aria-label="Filtrar período">
        <div><label for="de" class="sr-only">De</label><input id="de" type="date" name="de" value="{{ request('de') }}" class="input min-h-[40px] py-1.5"></div>
        <div><label for="ate" class="sr-only">Até</label><input id="ate" type="date" name="ate" value="{{ request('ate') }}" class="input min-h-[40px] py-1.5"></div>
        <button class="btn-secondary min-h-[40px]"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
        @if(request()->hasAny(['de', 'ate', 'periodo']))<a href="{{ route('admin.dashboard') }}" class="btn-ghost min-h-[40px]">Limpar</a>@endif
    </form>
</x-admin.header>

@php $c = $stats['cards']; $link = fn ($s) => route('admin.complaints.index', ['status' => $s]); @endphp
@if($muralPending)
    <a href="{{ route('admin.complaints.index', ['mural' => 'pendente']) }}" class="mb-4 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 hover:bg-amber-100">
        <x-icon name="megaphone" class="h-5 w-5 shrink-0" />
        <span class="flex-1"><strong>{{ $muralPending }}</strong> {{ $muralPending === 1 ? 'reclamação aguarda' : 'reclamações aguardam' }} aprovação para o mural.</span>
        <span class="font-semibold">Revisar <x-icon name="arrow-right" class="inline h-4 w-4" /></span>
    </a>
@endif
<div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <x-stat-card label="Total de reclamações" :value="$c['total']" icon="inbox" :href="route('admin.complaints.index')" />
    <x-stat-card label="Recebidas nesta semana" :value="$c['week']" icon="calendar" tone="sky" />
    <x-stat-card label="Aguardando análise" :value="$c['awaiting_analysis']" icon="clock" tone="amber" :href="$link('received')" />
    <x-stat-card label="Em organização" :value="$c['organizing']" icon="layers" tone="amber" :href="$link('organizing')" />
    <x-stat-card label="Encaminhadas" :value="$c['forwarded']" icon="send" tone="indigo" :href="$link('forwarded')" />
    <x-stat-card label="Aguardando resposta" :value="$c['awaiting_response']" icon="message" tone="red" :href="$link('awaiting_response')" />
    <x-stat-card label="Em resolução" :value="$c['in_resolution']" icon="refresh" tone="indigo" :href="$link('in_resolution')" />
    <x-stat-card label="Solucionadas" :value="$c['resolved']" icon="check-circle" :href="$link('resolved')" />
</div>

@if($c['total'] === 0)
    <x-empty-state class="mt-6" icon="chart" title="Ainda não há dados para os gráficos" description="Os gráficos são gerados automaticamente a partir das reclamações registradas no período selecionado." />
@else
<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="card p-5 xl:col-span-2" aria-labelledby="g-mes">
        <h2 id="g-mes" class="font-bold">Reclamações por mês e evolução das soluções</h2>
        <div class="mt-4 h-72"><canvas aria-label="Gráfico de reclamações recebidas e resolvidas por mês" role="img" data-chart="{{ json_encode(['type' => 'line', 'labels' => array_column($stats['months'], 'label'), 'datasets' => [['label' => 'Recebidas', 'data' => array_column($stats['months'], 'received')], ['label' => 'Resolvidas', 'data' => array_column($stats['months'], 'resolved')]]]) }}"></canvas></div>
    </section>
    <section class="card p-5" aria-labelledby="g-res">
        <h2 id="g-res" class="font-bold">Percentual de resolução</h2>
        <p class="mt-1 text-3xl font-extrabold text-brand-600 font-display">{{ number_format($stats['resolution_rate'], 1, ',', '.') }}%</p>
        <div class="mt-2 h-56"><canvas role="img" aria-label="Gráfico de resolução" data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => array_keys($stats['resolution_split']), 'datasets' => [['data' => array_values($stats['resolution_split']), 'backgroundColor' => ['#2E9E44', '#E31B54', '#F79009']]]]) }}"></canvas></div>
    </section>
    <section class="card p-5" aria-labelledby="g-cat">
        <h2 id="g-cat" class="font-bold">Por categoria</h2>
        <div class="mt-4 h-72"><canvas role="img" aria-label="Gráfico por categoria" data-chart="{{ json_encode(['type' => 'bar', 'horizontal' => true, 'labels' => array_keys($stats['by_category']), 'datasets' => [['label' => 'Reclamações', 'data' => array_values($stats['by_category'])]]]) }}"></canvas></div>
    </section>
    <section class="card p-5" aria-labelledby="g-reg">
        <h2 id="g-reg" class="font-bold">Por região</h2>
        <div class="mt-4 h-72"><canvas role="img" aria-label="Gráfico por região" data-chart="{{ json_encode(['type' => 'bar', 'labels' => array_keys($stats['by_region']), 'datasets' => [['label' => 'Reclamações', 'data' => array_values($stats['by_region']), 'backgroundColor' => '#1B3F94']]]) }}"></canvas></div>
    </section>
    <section class="card p-5" aria-labelledby="g-st">
        <h2 id="g-st" class="font-bold">Por status</h2>
        <div class="mt-4 h-72"><canvas role="img" aria-label="Gráfico por status" data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => array_keys(array_filter($stats['by_status'])), 'datasets' => [['data' => array_values(array_filter($stats['by_status']))]]]) }}"></canvas></div>
    </section>
</div>
@endif

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    @can('complaints.view')
    <section class="card overflow-hidden" aria-labelledby="t-urg">
        <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="t-urg" class="flex items-center gap-2 font-bold"><x-icon name="alert" class="h-5 w-5 text-red-500" /> Prioridade alta e urgente</h2><a href="{{ route('admin.complaints.index', ['prioridade' => 'urgent']) }}" class="text-sm font-semibold text-brand-600">Ver todas</a></div>
        @forelse($urgent as $item)
            <a href="{{ route('admin.complaints.show', $item) }}" class="flex items-center gap-3 border-b border-line/60 px-5 py-3 last:border-0 hover:bg-surface">
                <x-badge :tone="$item->priority->tone()">{{ $item->priority->label() }}</x-badge>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">{{ $item->title }}</span><span class="text-xs text-muted">{{ $item->protocol }} · {{ $item->region }}</span></span>
                <x-status-badge :status="$item->status" />
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">Nenhuma demanda urgente em aberto.</p>
        @endforelse
    </section>
    <section class="card overflow-hidden" aria-labelledby="t-last">
        <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="t-last" class="font-bold">Últimas reclamações</h2><a href="{{ route('admin.complaints.index') }}" class="text-sm font-semibold text-brand-600">Ver todas</a></div>
        @forelse($latest as $item)
            <a href="{{ route('admin.complaints.show', $item) }}" class="flex items-center gap-3 border-b border-line/60 px-5 py-3 last:border-0 hover:bg-surface">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg" style="background: {{ $item->category->color }}1A; color: {{ $item->category->color }}"><x-icon :name="$item->category->icon" class="h-4 w-4" /></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">{{ $item->title }}</span><span class="text-xs text-muted">{{ $item->created_at->diffForHumans() }} · {{ $item->region }}</span></span>
                <x-status-badge :status="$item->status" />
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">Nenhuma reclamação registrada ainda.</p>
        @endforelse
    </section>
    @endcan
    <section class="card overflow-hidden" aria-labelledby="t-over">
        <div class="border-b border-line px-5 py-4"><h2 id="t-over" class="flex items-center gap-2 font-bold"><x-icon name="clock" class="h-5 w-5 text-amber-500" /> Encaminhamentos com prazo vencido</h2></div>
        @forelse($overdue as $f)
            <a href="{{ route('admin.forwardings.show', $f) }}" class="flex items-center justify-between gap-3 border-b border-line/60 px-5 py-3 last:border-0 hover:bg-surface">
                <span><span class="block text-sm font-semibold">{{ $f->number }} · {{ $f->recipient->name }}</span><span class="text-xs text-red-600">Prazo: {{ $f->response_due_on->format('d/m/Y') }}</span></span>
                <x-status-badge :status="$f->status" />
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">Nenhum encaminhamento com prazo vencido.</p>
        @endforelse
    </section>
    <section class="card overflow-hidden" aria-labelledby="t-rep">
        <div class="border-b border-line px-5 py-4"><h2 id="t-rep" class="font-bold">Relatórios aguardando revisão</h2></div>
        @forelse($draftReports as $r)
            <a href="{{ route('admin.reports.show', $r) }}" class="flex items-center justify-between gap-3 border-b border-line/60 px-5 py-3 last:border-0 hover:bg-surface">
                <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $r->title }}</span><span class="text-xs text-muted">{{ $r->number }} · {{ $r->periodLabel() }}</span></span>
                <x-badge tone="amber">Revisar</x-badge>
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">Nenhum relatório pendente de revisão.</p>
        @endforelse
    </section>
</div>
@endsection

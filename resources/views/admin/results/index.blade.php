@extends('layouts.admin', ['title' => 'Resultados alcançados'])

@section('content')
<x-admin.header title="Resultados alcançados" description="Escolha o que aparece em destaque na página inicial. O site mostra 3 por vez no computador e 1 por vez no celular (o morador passa para o lado para ver os demais)." />

{{-- ===== Resultados em destaque ===== --}}
<section class="card p-5 sm:p-6" aria-labelledby="res-destaque">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="res-destaque" class="text-lg font-bold">Resultados em destaque na página inicial</h2>
        <x-badge :tone="$featuredResults->count() >= $limit ? 'amber' : 'green'">{{ $featuredResults->count() }} de {{ $limit }}</x-badge>
    </div>
    @if($featuredResults->isEmpty())
        <p class="mt-3 rounded-xl bg-surface p-4 text-sm text-muted">Nenhum resultado escolhido. Enquanto isso, a página inicial mostra automaticamente os resultados verificados mais recentes.</p>
    @else
        <ol class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach($featuredResults as $i => $p)
                <li class="flex flex-col rounded-xl border border-leaf-500/40 bg-leaf-50 p-4">
                    <p class="text-xs font-semibold text-leaf-700">{{ $i + 1 }}º · {{ $p->category?->name }}</p>
                    <a href="{{ route('admin.community.edit', $p) }}" class="mt-1 line-clamp-2 font-semibold hover:text-brand-700">{{ $p->title }}</a>
                    <p class="mt-1 text-xs text-muted">Solucionado em {{ $p->solved_on?->format('d/m/Y') ?? '-' }}</p>
                    <form method="POST" action="{{ route('admin.results.toggle', $p) }}" class="mt-3">@csrf
                        <button class="btn-secondary btn-sm w-full"><x-icon name="x" class="h-4 w-4" /> Retirar do destaque</button>
                    </form>
                </li>
            @endforeach
        </ol>
    @endif

    <h3 class="mt-8 text-sm font-bold uppercase tracking-wide text-muted">Resultados verificados disponíveis</h3>
    @if($availableResults->isEmpty())
        <p class="mt-3 text-sm text-muted">Nenhum outro resultado verificado. Veja abaixo o que falta para publicar novos resultados.</p>
    @else
        <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
            @foreach($availableResults as $p)
                <li class="flex flex-wrap items-center gap-3 p-3">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.community.edit', $p) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $p->title }}</a>
                        <p class="text-xs text-muted">{{ $p->category?->name }} · solucionado em {{ $p->solved_on?->format('d/m/Y') ?? '-' }}@unless($p->is_published) · <strong class="text-amber-700">não publicado no mural</strong>@endunless</p>
                    </div>
                    @if($p->is_published)
                        <form method="POST" action="{{ route('admin.results.toggle', $p) }}">@csrf
                            <button class="btn-green btn-sm" @disabled($featuredResults->count() >= $limit)><x-icon name="star" class="h-4 w-4" /> Destacar</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>

{{-- ===== O que falta para virar resultado ===== --}}
<section class="card mt-6 p-5 sm:p-6" aria-labelledby="res-pendentes">
    <h2 id="res-pendentes" class="text-lg font-bold">Resolvidas que ainda não são resultados</h2>
    <p class="mt-1 text-sm text-muted">Um resultado aparece no site depois de publicado no mural e com a solução <strong>verificada</strong> pela equipe. Nada é publicado automaticamente: o texto é revisado para retirar dados pessoais.</p>

    <div class="mt-5 grid gap-6 lg:grid-cols-3">
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wide text-muted">Reclamações resolvidas</h3>
            <ul class="mt-3 space-y-2">
                @forelse($pendingComplaints as $c)
                    <li class="rounded-xl border border-line p-3">
                        <p class="font-mono text-xs text-muted">{{ $c->protocol }}@if($c->is_sensitive) · <span class="text-red-700">sensível</span>@endif</p>
                        <a href="{{ route('admin.complaints.show', $c) }}" class="line-clamp-2 text-sm font-semibold hover:text-brand-700">{{ $c->title }}</a>
                        <a href="{{ route('admin.community.create', ['complaint' => $c->id]) }}" class="btn-secondary btn-sm mt-2 w-full"><x-icon name="megaphone" class="h-4 w-4" /> Publicar como resultado</a>
                    </li>
                @empty
                    <li class="text-sm text-muted">Nenhuma reclamação resolvida pendente.</li>
                @endforelse
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wide text-muted">Demandas coletivas resolvidas</h3>
            <ul class="mt-3 space-y-2">
                @forelse($pendingDemands as $d)
                    <li class="rounded-xl border border-line p-3">
                        <p class="font-mono text-xs text-muted">{{ $d->code }}</p>
                        <a href="{{ route('admin.demands.show', $d) }}" class="line-clamp-2 text-sm font-semibold hover:text-brand-700">{{ $d->title }}</a>
                        <a href="{{ route('admin.community.create', ['demand' => $d->id]) }}" class="btn-secondary btn-sm mt-2 w-full"><x-icon name="megaphone" class="h-4 w-4" /> Publicar como resultado</a>
                    </li>
                @empty
                    <li class="text-sm text-muted">Nenhuma demanda resolvida pendente.</li>
                @endforelse
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wide text-muted">Publicações aguardando verificação</h3>
            <ul class="mt-3 space-y-2">
                @forelse($awaitingVerification as $p)
                    <li class="rounded-xl border border-line p-3">
                        <x-badge :tone="$p->solution_stage->tone()">{{ $p->solution_stage->label() }}</x-badge>
                        <p class="mt-1 line-clamp-2 text-sm font-semibold">{{ $p->title }}</p>
                        <a href="{{ route('admin.community.edit', $p) }}#sol" class="btn-secondary btn-sm mt-2 w-full"><x-icon name="check-circle" class="h-4 w-4" /> Registrar solução</a>
                    </li>
                @empty
                    <li class="text-sm text-muted">Nada aguardando verificação.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>

{{-- ===== Demandas em destaque ===== --}}
<section class="card mt-6 p-5 sm:p-6" aria-labelledby="dem-destaque">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="dem-destaque" class="text-lg font-bold">Demandas em destaque na página inicial</h2>
        <x-badge :tone="$featuredDemands->count() >= $limit ? 'amber' : 'green'">{{ $featuredDemands->count() }} de {{ $limit }}</x-badge>
    </div>
    <p class="mt-1 text-sm text-muted">Sem escolha, a página inicial mostra as demandas publicadas com mais apoios.</p>
    @if($featuredDemands->isEmpty() && $openDemands->isEmpty())
        <p class="mt-3 rounded-xl bg-surface p-4 text-sm text-muted">Ainda não há demandas publicadas no mural.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-xl border border-line">
            @foreach($featuredDemands->concat($openDemands) as $p)
                <li class="flex flex-wrap items-center gap-3 p-3 {{ $p->is_featured ? 'bg-gold-50' : '' }}">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.community.edit', $p) }}" class="line-clamp-1 font-semibold hover:text-brand-700">{{ $p->title }}</a>
                        <p class="text-xs text-muted">{{ $p->category?->name }} · {{ $p->supports_count }} {{ $p->supports_count === 1 ? 'apoio' : 'apoios' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.results.toggle-demand', $p) }}">@csrf
                        @if($p->is_featured)
                            <button class="btn-secondary btn-sm"><x-icon name="x" class="h-4 w-4" /> Retirar</button>
                        @else
                            <button class="btn-primary btn-sm" @disabled($featuredDemands->count() >= $limit)><x-icon name="star" class="h-4 w-4" /> Destacar</button>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection

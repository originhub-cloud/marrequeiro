@extends('layouts.public', ['title' => 'Início', 'description' => 'Voz do Marrequeiro: registre reclamações, acompanhe pelo protocolo, apoie as demandas da comunidade e acompanhe os resultados e a prestação de contas.'])

@push('head')
    <link rel="preload" as="image" href="{{ asset('images/bandeira-800.webp') }}" imagesrcset="{{ asset('images/bandeira-800.webp') }} 800w, {{ asset('images/bandeira.webp') }} 1600w" imagesizes="100vw">
@endpush

@section('hero')
{{-- Celular: bandeira em cima e textos abaixo. Computador: bandeira ocupando toda a seção, textos por cima. --}}
<section class="relative overflow-hidden bg-mist lg:flex lg:min-h-[600px] lg:items-center lg:bg-brand-900">
    <div class="container-page pt-4 lg:absolute lg:inset-0 lg:max-w-none lg:p-0">
        <picture>
            <source type="image/webp" srcset="{{ asset('images/bandeira-800.webp') }} 800w, {{ asset('images/bandeira.webp') }} 1600w" sizes="100vw">
            <img src="{{ asset('images/bandeira.jpg') }}" width="1600" height="900" fetchpriority="high"
                 alt="Bandeira do P.A. Marrequeiro: faixas azul, branca e amarela com o brasão da comunidade ao centro"
                 class="aspect-[16/9] w-full rounded-3xl object-cover shadow-lift ring-1 ring-black/5 lg:aspect-auto lg:h-full lg:rounded-none lg:opacity-50 lg:shadow-none lg:ring-0 lg:saturate-[.85]">
        </picture>
        {{-- Véu escuro para garantir a leitura do texto sobre a imagem --}}
        <div class="absolute inset-0 hidden bg-gradient-to-r from-brand-900 via-brand-900/75 to-brand-900/20 lg:block"></div>
        <div class="absolute inset-x-0 bottom-0 hidden h-40 bg-gradient-to-t from-brand-900/80 to-transparent lg:block"></div>
    </div>

    <div class="container-page relative pb-8 pt-6 sm:py-10 lg:py-24">
        <div class="animate-fade-up lg:max-w-2xl">
            <span class="eyebrow lg:bg-white/10 lg:text-gold-300 lg:ring-1 lg:ring-white/20"><x-icon name="megaphone" class="h-3.5 w-3.5" /> Participação comunitária</span>
            <h1 class="mt-4 text-[28px] font-extrabold leading-[1.15] text-ink sm:text-5xl lg:text-[56px] lg:text-white lg:drop-shadow">
                Uma comunidade melhor começa quando a gente <span class="text-brand-600 lg:text-gold-300">se faz ouvir.</span>
            </h1>
            <p class="mt-4 text-base leading-relaxed text-muted sm:mt-6 sm:text-lg lg:text-white/90">
                Identifique problemas, registre reclamações e ajude a transformar o Marrequeiro. Sua participação é fundamental para construir uma comunidade melhor.
            </p>
            <div class="mt-6 grid gap-3 sm:mt-8 sm:flex">
                <a href="{{ route('complaints.create') }}" class="btn-green btn-lg"><x-icon name="plus" /> Fazer uma reclamação</a>
                <a href="{{ route('tracking.index') }}" class="btn-secondary btn-lg lg:border-white/40 lg:bg-white/10 lg:text-white lg:hover:bg-white/20"><x-icon name="search" /> Acompanhar reclamação</a>
            </div>
            <ul class="mt-6 grid grid-cols-3 gap-2 sm:mt-8 sm:gap-3">
                @foreach([['lock', 'Pode ser anônima'], ['eye-off', 'Dados nunca públicos'], ['clock', 'Leva poucos minutos']] as [$icon, $text])
                    <li class="flex flex-col items-center gap-1.5 rounded-2xl bg-white px-2 py-3 text-center shadow-depth sm:flex-row lg:shadow-none sm:gap-2 sm:px-3 sm:text-left lg:bg-white/10 lg:ring-1 lg:ring-white/15 lg:backdrop-blur-sm">
                        <x-icon :name="$icon" class="h-5 w-5 shrink-0 text-brand-500 lg:text-gold-300" />
                        <span class="text-xs font-semibold leading-tight text-ink sm:text-sm lg:text-white">{{ $text }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="lg:absolute lg:inset-x-0 lg:bottom-0"><x-flag-stripe /></div>
</section>
@endsection

@section('content')
<div class="home-page bg-mist pb-14 pt-px sm:pb-20">
{{-- Indicadores reais --}}
<section class="container-page mt-8 sm:mt-12" aria-labelledby="indicadores">
    <h2 id="indicadores" class="sr-only">Indicadores da plataforma</h2>
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat-card label="Reclamações recebidas" :value="$indicators['received']" icon="inbox" />
        <x-stat-card label="Demandas encaminhadas" :value="$indicators['forwarded']" icon="send" tone="gold" />
        <x-stat-card label="Problemas solucionados" :value="$indicators['solved']" icon="check-circle" tone="leaf" />
        <x-stat-card label="Aguardando resposta" :value="$indicators['awaiting']" icon="clock" tone="sky" />
    </div>
    <p class="mt-3 text-center text-xs text-muted">Números atualizados automaticamente a partir dos registros da plataforma.</p>
</section>

{{-- Atalhos para as páginas de apoio --}}
<section class="container-page mt-8 grid gap-3 sm:grid-cols-2" aria-label="Saiba mais">
    <a href="{{ route('pages.how') }}" class="card card-hover flex items-center gap-4 p-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="list" /></span>
        <span class="min-w-0 flex-1"><span class="block font-bold text-ink">Como funciona?</span><span class="block text-sm text-muted">Do relato à solução, passo a passo.</span></span>
        <x-icon name="chevron-right" class="h-5 w-5 text-muted" />
    </a>
    <a href="{{ route('pages.categories') }}" class="card card-hover flex items-center gap-4 p-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-700"><x-icon name="tag" /></span>
        <span class="min-w-0 flex-1"><span class="block font-bold text-ink">Sobre o que você quer falar?</span><span class="block text-sm text-muted">Veja os assuntos e comece sua reclamação.</span></span>
        <x-icon name="chevron-right" class="h-5 w-5 text-muted" />
    </a>
</section>

{{-- Demandas em destaque --}}
<section class="mt-12 sm:mt-20" aria-labelledby="destaques">
    <div class="container-page">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <span class="eyebrow">Mural da comunidade</span>
                <h2 id="destaques" class="mt-3 text-2xl font-extrabold sm:text-4xl">Demandas em destaque</h2>
                <p class="mt-2 text-muted">Problemas coletivos revisados e publicados pela equipe. Apoie os que também afetam você.</p>
            </div>
            <a href="{{ route('community.index') }}" class="btn-secondary self-start sm:self-auto">Ver mural <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        @if($featured->isEmpty())
            <x-empty-state class="mt-8" icon="megaphone" title="Nenhuma demanda em destaque no momento" description="Veja no mural todas as reclamações da comunidade que ainda aguardam solução." />
        @else
            <x-carousel class="mt-8" label="Demandas em destaque" :count="$featured->count()">
                @foreach($featured as $post)
                    <div class="carousel-item"><x-post-card :post="$post" class="h-full" /></div>
                @endforeach
            </x-carousel>
        @endif
    </div>
</section>

{{-- Resultados --}}
<section class="container-page mt-12 sm:mt-20" aria-labelledby="resultados">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="eyebrow"><x-icon name="check-circle" class="h-3.5 w-3.5" /> Prestação de contas</span>
            <h2 id="resultados" class="mt-3 text-2xl font-extrabold sm:text-4xl">Resultados alcançados</h2>
            <p class="mt-2 text-muted">Somente soluções verificadas pela equipe aparecem aqui.</p>
        </div>
        <a href="{{ route('results.index') }}" class="btn-secondary self-start sm:self-auto">Ver resultados <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </div>
    @if($results->isEmpty())
        <x-empty-state class="mt-8" icon="check-circle" title="Os primeiros resultados estão a caminho" description="Quando um problema for solucionado e a solução verificada pela equipe, ele será documentado aqui, com fotos de antes e depois sempre que possível." />
    @else
        <x-carousel class="mt-8" label="Resultados alcançados" :count="$results->count()">
            @foreach($results as $post)
                <div class="carousel-item"><x-result-card :post="$post" class="h-full" /></div>
            @endforeach
        </x-carousel>
    @endif
</section>

{{-- Compromisso --}}
<section class="container-page mt-12 sm:mt-20" aria-labelledby="compromisso">
    <div class="relative overflow-hidden rounded-3xl bg-brand-700 px-5 py-10 text-white sm:rounded-[2rem] sm:px-12 lg:px-16">
        <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-gold-400/25 blur-2xl" aria-hidden="true"></div>
        <div class="relative grid gap-8 lg:grid-cols-5 lg:items-center">
            <div class="lg:col-span-3">
                <h2 id="compromisso" class="text-2xl font-extrabold sm:text-4xl">Compromisso com a comunidade</h2>
                <p class="mt-4 leading-relaxed text-brand-50/90 sm:text-lg">
                    Cada reclamação registrada é uma prova de que o problema existe. Quanto mais moradores participam, mais forte fica a voz do Marrequeiro diante dos órgãos públicos.
                    Organizamos, documentamos e cobramos, com transparência e respeito à privacidade de cada um.
                </p>
            </div>
            <ul class="space-y-4 lg:col-span-2">
                <li class="flex gap-3"><x-icon name="shield" class="mt-0.5 h-6 w-6 shrink-0 text-gold-300" /><span><strong class="block">Privacidade em primeiro lugar</strong><span class="text-sm text-brand-50/80">Sua identidade nunca é divulgada.</span></span></li>
                <li class="flex gap-3"><x-icon name="eye" class="mt-0.5 h-6 w-6 shrink-0 text-gold-300" /><span><strong class="block">Transparência</strong><span class="text-sm text-brand-50/80">Acompanhe cada etapa pelo protocolo.</span></span></li>
                <li class="flex gap-3"><x-icon name="users" class="mt-0.5 h-6 w-6 shrink-0 text-gold-300" /><span><strong class="block">Força coletiva</strong><span class="text-sm text-brand-50/80">Demandas agrupadas ganham prioridade.</span></span></li>
            </ul>
        </div>
        <div class="relative mt-8 flex justify-center">
            <a href="{{ route('complaints.create') }}" class="btn-green btn-lg w-full sm:w-auto"><x-icon name="plus" /> Registrar uma reclamação</a>
        </div>
    </div>
</section>

@if($news->isNotEmpty())
<section class="container-page mt-12 sm:mt-20" aria-labelledby="noticias">
    <div class="flex items-end justify-between gap-4">
        <h2 id="noticias" class="text-2xl font-extrabold sm:text-3xl">Notícias e atualizações</h2>
        <a href="{{ route('news.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Ver todas →</a>
    </div>
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        @foreach($news as $item)
            <x-news-card :news="$item" />
        @endforeach
    </div>
</section>
@endif
</div>
@endsection

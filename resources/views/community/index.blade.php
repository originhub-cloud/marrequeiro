@extends('layouts.public', ['title' => 'Mural da Comunidade', 'description' => 'Reclamações da comunidade do Marrequeiro que ainda aguardam solução e as demandas em destaque. Apoie os problemas que também afetam você.'])

@section('hero')
<x-page-hero eyebrow="Mural da comunidade" icon="megaphone" title="Problemas que afetam todos nós" description="Reclamações da comunidade que ainda aguardam solução, revisadas pela equipe antes de aparecer aqui. Nomes de quem reclamou nunca aparecem, e assuntos sensíveis não são exibidos." />
@endsection

@section('content')
@if($featured->isNotEmpty())
    <section class="container-page pt-8" aria-labelledby="destaques">
        <h2 id="destaques" class="text-2xl font-extrabold sm:text-3xl">Demandas em destaque</h2>
        <p class="mt-1 text-muted">Selecionadas pela equipe. Apoie as que também afetam você.</p>
        <x-carousel class="mt-6" label="Demandas em destaque" :count="$featured->count()">
            @foreach($featured as $post)
                <div class="carousel-item"><x-post-card :post="$post" :supported="in_array($post->id, $supported)" class="h-full" /></div>
            @endforeach
        </x-carousel>
    </section>
@endif

<section id="em-aberto" class="container-page scroll-mt-24 py-8" aria-labelledby="em-aberto-titulo">
    <h2 id="em-aberto-titulo" class="text-2xl font-extrabold sm:text-3xl">Reclamações em aberto</h2>
    <p class="mt-1 text-muted">{{ $complaints->total() }} {{ $complaints->total() === 1 ? 'reclamação ainda não resolvida' : 'reclamações ainda não resolvidas' }}.</p>

    {{-- Filtro só no computador/tablet; no celular a lista fica direta --}}
    <form method="GET" class="card mt-6 hidden gap-3 p-4 sm:grid sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="Filtrar reclamações">
        <div class="lg:col-span-2">
            <label for="busca" class="sr-only">Buscar</label>
            <input id="busca" name="busca" value="{{ $filters['busca'] ?? '' }}" class="input" placeholder="Buscar reclamações…">
        </div>
        <div>
            <label for="categoria" class="sr-only">Categoria</label>
            <select id="categoria" name="categoria" class="input">
                <option value="">Todas as categorias</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(($filters['categoria'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Todos os status</option>
                @foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <button class="btn-primary"><x-icon name="filter" class="h-4 w-4" /> Filtrar</button>
    </form>

    @if($complaints->isEmpty())
        <x-empty-state class="mt-8" icon="megaphone" title="Nenhuma reclamação encontrada" description="{{ array_filter($filters) ? 'Tente ajustar os filtros.' : 'Não há reclamações em aberto no momento.' }}">
            <a href="{{ route('complaints.create') }}" class="btn-green"><x-icon name="plus" class="h-4 w-4" /> Fazer uma reclamação</a>
        </x-empty-state>
    @else
        <div class="scroll-mt-24" x-data="mobilePager({{ $complaints->count() }}, {{ ($complaints->currentPage() - 1) * $complaints->perPage() }}, {{ $complaints->total() }}, @js($complaints->previousPageUrl()), @js($complaints->nextPageUrl()))">
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($complaints as $complaint)
                    <div class="flex" x-show="visible({{ $loop->index }})">
                        <x-complaint-card :complaint="$complaint" class="w-full" />
                    </div>
                @endforeach
            </div>
            {{-- Celular: 5 por vez --}}
            <nav class="mt-6 flex items-center justify-between gap-3 sm:hidden" x-show="mobile && (pages > 1 || prevUrl || nextUrl)" x-cloak aria-label="Paginação das reclamações">
                <button type="button" class="btn-secondary btn-sm" @click="prev()" :disabled="page === 0 && !prevUrl"><x-icon name="arrow-left" class="h-4 w-4" /> Anterior</button>
                <span class="text-sm text-muted" x-text="`${from} a ${to} de ${total}`"></span>
                <button type="button" class="btn-secondary btn-sm" @click="next()" :disabled="page === pages - 1 && !nextUrl">Próxima <x-icon name="arrow-right" class="h-4 w-4" /></button>
            </nav>
            {{-- Computador: paginação normal --}}
            <div class="mt-8 hidden sm:block">{{ $complaints->links() }}</div>
        </div>
    @endif
</section>
@endsection

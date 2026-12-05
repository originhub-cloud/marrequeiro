@extends('layouts.public', ['title' => $news->title, 'description' => $news->summary, 'ogImage' => $news->coverUrl(), 'ogType' => 'article', 'noindex' => ! $news->isPublished()])

@push('head')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => \Illuminate\Support\Str::limit($news->title, 110, ''),
    'description' => $news->summary,
    'image' => $news->coverUrl() ? [url($news->coverUrl())] : null,
    'datePublished' => $news->published_at?->toAtomString(),
    'dateModified' => $news->updated_at?->toAtomString(),
    'mainEntityOfPage' => route('news.show', $news),
    'inLanguage' => 'pt-BR',
    'publisher' => ['@type' => 'Organization', 'name' => config('voz.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/brasao-lg.png')]],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<article class="container-page py-10">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('news.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-brand-700"><x-icon name="arrow-left" class="h-4 w-4" /> Notícias</a>
        @unless($news->isPublished())
            <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900">Pré-visualização: esta notícia ainda não está publicada.</div>
        @endunless
        <time class="mt-6 block text-sm font-semibold text-brand-600">{{ $news->published_at?->translatedFormat('d \d\e F \d\e Y') ?? 'Rascunho' }}</time>
        <h1 class="mt-2 text-3xl font-extrabold leading-tight sm:text-4xl">{{ $news->title }}</h1>
        <p class="mt-4 text-lg text-muted">{{ $news->summary }}</p>
        <p class="mt-4 text-sm text-muted">Por {{ $news->author?->name ?? 'Equipe' }}</p>
        @if($news->coverUrl())<img src="{{ $news->coverUrl() }}" alt="" class="mt-8 aspect-[16/9] w-full rounded-2xl object-cover">@endif
        {{-- Conteúdo sanitizado no momento do salvamento (HTMLPurifier) --}}
        <div class="prose-content mt-8">{!! $news->content !!}</div>
    </div>
    @if($more->isNotEmpty())
        <div class="mx-auto mt-16 max-w-5xl">
            <h2 class="text-xl font-bold">Leia também</h2>
            <div class="mt-5 grid gap-5 md:grid-cols-3">@foreach($more as $item)<x-news-card :news="$item" />@endforeach</div>
        </div>
    @endif
</article>
@endsection

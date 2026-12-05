@extends('layouts.public', ['title' => 'Notícias e atualizações', 'description' => 'Notícias, avisos e atualizações sobre as demandas e conquistas da comunidade do Marrequeiro.'])

@section('hero')
<x-page-hero eyebrow="Notícias" icon="newspaper" title="Notícias e atualizações" description="Comunicados, conquistas e novidades da comunidade." />
@endsection

@section('content')
<div class="container-page py-8">
    @if($news->isEmpty())
        <x-empty-state icon="newspaper" title="Nenhuma notícia publicada" description="Os comunicados da equipe aparecerão aqui." />
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($news as $item)<x-news-card :news="$item" />@endforeach
        </div>
        <div class="mt-8">{{ $news->links() }}</div>
    @endif
</div>
@endsection

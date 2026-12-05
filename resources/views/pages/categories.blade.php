@extends('layouts.public', ['title' => 'Sobre o que você quer falar?', 'description' => 'Escolha o assunto da sua reclamação e ajude a melhorar o Marrequeiro.'])

@section('hero')
<x-page-hero eyebrow="Assuntos" icon="tag" title="Sobre o que você quer falar?" description="Escolha um assunto para começar sua reclamação. Se não encontrar o seu, use “Outros” ou deixe sem assunto." />
@endsection

@section('content')
<section class="container-page py-8 sm:py-12">
    @if($categories->isEmpty())
        <x-empty-state icon="tag" title="Nenhum assunto disponível" description="Você ainda pode registrar sua reclamação sem escolher um assunto.">
            <a href="{{ route('complaints.create') }}" class="btn-green">Fazer uma reclamação</a>
        </x-empty-state>
    @else
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach($categories as $category)
                <a href="{{ route('complaints.create', ['categoria' => $category->slug]) }}" class="card card-hover group flex flex-col items-center gap-3 p-4 text-center sm:items-start sm:p-5 sm:text-left">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl transition group-hover:scale-105" style="background: {{ $category->color }}1A; color: {{ $category->color }}">
                        <x-icon :name="$category->icon" class="h-7 w-7" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-bold leading-tight text-ink group-hover:text-brand-700">{{ $category->name }}</span>
                        @if($category->description)<span class="mt-1 hidden text-sm leading-snug text-muted sm:block">{{ $category->description }}</span>@endif
                    </span>
                </a>
            @endforeach
        </div>
        <p class="mt-6 text-center text-sm text-muted">
            O assunto é opcional. <a href="{{ route('complaints.create') }}" class="font-semibold text-brand-600 underline">Fazer reclamação sem escolher assunto</a>
        </p>
    @endif
</section>
@endsection

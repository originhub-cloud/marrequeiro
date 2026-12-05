@extends('layouts.public', ['title' => 'Resultados e Conquistas', 'description' => 'Problemas do Marrequeiro que foram resolvidos de verdade, com a solução verificada pela equipe e fotos de antes e depois.'])

@section('hero')
<x-page-hero eyebrow="Prestação de contas" icon="check-circle" title="Resultados e Conquistas" description="Problemas com solução comprovada. Uma demanda só entra aqui depois que a equipe verifica que a solução aconteceu de fato. Promessas não contam." />
@endsection

@section('content')
<div class="container-page py-8">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Soluções verificadas" :value="$counts['verified']" icon="check-circle" />
        <x-stat-card label="Soluções em execução" :value="$counts['in_execution']" icon="refresh" tone="indigo" />
        <x-stat-card label="Soluções apenas informadas" :value="$counts['informed']" icon="info" tone="amber" hint="Aguardando verificação" />
    </div>

    <h2 class="mt-12 text-2xl font-extrabold">Soluções verificadas</h2>
    @if($verified->isEmpty())
        <x-empty-state class="mt-6" icon="check-circle" title="Nenhuma solução verificada ainda" description="Quando a equipe confirmar a solução de uma demanda, ela será documentada aqui com fotos de antes e depois." />
    @else
        <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($verified as $post)<x-result-card :post="$post" />@endforeach
        </div>
        <div class="mt-8">{{ $verified->links() }}</div>
    @endif

    @if($inProgress->isNotEmpty())
        <h2 class="mt-14 text-2xl font-extrabold">Em andamento</h2>
        <p class="mt-1 text-sm text-muted">O órgão responsável informou ou iniciou a solução. Ainda não verificada pela equipe.</p>
        <ul class="mt-6 grid gap-3 md:grid-cols-2">
            @foreach($inProgress as $post)
                <li class="card flex items-center justify-between gap-4 p-4">
                    <div class="min-w-0"><a href="{{ route('community.show', $post) }}" class="font-semibold hover:text-brand-700">{{ $post->title }}</a><p class="text-xs text-muted">{{ $post->category->name }} · {{ $post->region }}</p></div>
                    <x-badge :tone="$post->solution_stage->tone()">{{ $post->solution_stage === \App\Enums\SolutionStage::InExecution ? 'Em execução' : 'Informada' }}</x-badge>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection

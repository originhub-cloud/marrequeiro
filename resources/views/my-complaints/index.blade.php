@extends('layouts.public', ['title' => 'Minhas reclamações', 'noindex' => true])

@section('content')
<div class="container-page py-10">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold sm:text-3xl">Olá, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}!</h1>
            <p class="mt-1 text-muted">Acompanhe as reclamações registradas com sua conta.</p>
        </div>
        <a href="{{ route('complaints.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nova reclamação</a>
    </div>

    @if($complaints->isEmpty())
        <x-empty-state class="mt-8" icon="inbox" title="Você ainda não registrou reclamações" description="Reclamações identificadas feitas com login aparecem aqui. Reclamações anônimas são acompanhadas pelo protocolo e código de acesso.">
            <a href="{{ route('tracking.index') }}" class="btn-secondary">Acompanhar por protocolo</a>
        </x-empty-state>
    @else
        <ul class="mt-8 space-y-3">
            @foreach($complaints as $c)
                <li>
                    <a href="{{ route('my-complaints.show', $c) }}" class="card card-hover flex flex-col gap-3 p-5 sm:flex-row sm:items-center">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" style="background: {{ $c->category->color }}1A; color: {{ $c->category->color }}"><x-icon :name="$c->category->icon" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold">{{ $c->title }}</span>
                            <span class="block text-xs text-muted"><span class="font-mono">{{ $c->protocol }}</span> · {{ $c->category->name }} · {{ $c->created_at->format('d/m/Y') }}</span>
                        </span>
                        <x-status-badge :status="$c->status" />
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $complaints->links() }}</div>
    @endif

    @if($supports->isNotEmpty())
        <h2 class="mt-12 text-xl font-bold">Demandas que você apoia</h2>
        <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($supports as $post)
                <a href="{{ route('community.show', $post) }}" class="card card-hover block p-5">
                    <p class="text-xs font-semibold uppercase" style="color: {{ $post->category->color }}">{{ $post->category->name }}</p>
                    <p class="mt-1 font-bold">{{ $post->title }}</p>
                    <div class="mt-3 flex items-center justify-between text-xs text-muted"><x-status-badge :status="$post->status" /><span>{{ $post->supports_count }} apoios</span></div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection

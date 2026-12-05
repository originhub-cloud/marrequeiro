@extends('layouts.public', ['title' => 'Como funciona', 'description' => 'Veja como a sua reclamação chega aos responsáveis: do relato à solução, passo a passo.'])

@section('hero')
<x-page-hero eyebrow="Passo a passo" icon="list" title="Como funciona?" description="Um caminho simples e transparente entre o problema e a solução." />
@endsection

@section('content')
@php
    $steps = [
        ['search', 'Você identifica um problema', 'Rua escura, som alto, falta de água, problema na escola ou no posto… tudo o que afeta a comunidade.'],
        ['edit', 'Registra sua reclamação', 'Conte o que acontece em poucas linhas. Pode ser identificada, só com o seu nome, ou anônima.'],
        ['layers', 'A equipe analisa e organiza', 'Reclamações parecidas são agrupadas e priorizadas. Juntas, elas ganham força.'],
        ['send', 'Encaminhamos aos responsáveis', 'Enviamos relatórios à prefeitura, secretarias, vereadores e imprensa, sempre sem expor quem reclamou.'],
        ['bell', 'Você acompanha tudo', 'Com o protocolo e o código de acesso, você vê cada atualização e as respostas dos órgãos.'],
        ['check-circle', 'Prestamos contas', 'Quando o problema é resolvido e a solução é verificada, o resultado é publicado para todos.'],
    ];
@endphp
<section class="container-page py-8 sm:py-12">
    <ol class="relative mx-auto max-w-3xl space-y-4 sm:space-y-5">
        @foreach($steps as $i => [$icon, $title, $text])
            <li class="card flex gap-4 p-4 sm:p-6">
                <span class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $i % 2 ? 'bg-gold-400 text-brand-900' : 'bg-brand-600 text-white' }} shadow-sm">
                    <x-icon :name="$icon" />
                    <span class="absolute -right-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white text-xs font-extrabold text-brand-700 ring-2 ring-brand-100">{{ $i + 1 }}</span>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold">{{ $title }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted sm:text-base">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>

    <div class="mx-auto mt-8 max-w-3xl rounded-3xl bg-brand-50 p-5 sm:p-8">
        <h2 class="text-lg font-bold text-brand-900">Sua privacidade está protegida</h2>
        <ul class="mt-3 space-y-2 text-sm text-brand-900/80 sm:text-base">
            <li class="flex gap-2"><x-icon name="lock" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" /> Seu nome nunca aparece no mural, no mapa ou nos relatórios públicos.</li>
            <li class="flex gap-2"><x-icon name="key" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" /> Reclamações anônimas são acompanhadas pelo protocolo e por um código secreto.</li>
            <li class="flex gap-2"><x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" /> Fotos e arquivos ficam guardados de forma privada.</li>
        </ul>
    </div>

    <div class="mx-auto mt-8 grid max-w-3xl gap-3 sm:flex sm:justify-center">
        <a href="{{ route('complaints.create') }}" class="btn-green btn-lg"><x-icon name="plus" /> Fazer uma reclamação</a>
        <a href="{{ route('pages.categories') }}" class="btn-secondary btn-lg"><x-icon name="tag" /> Ver os assuntos</a>
    </div>
</section>
@endsection

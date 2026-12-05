@extends('layouts.public', ['title' => 'Prestação de contas', 'description' => 'Relatórios com as reclamações da comunidade do Marrequeiro enviados aos órgãos responsáveis. Veja para quem e quando foram enviados e baixe o PDF.'])

@section('hero')
<x-page-hero eyebrow="Transparência" icon="file" title="Prestação de contas" description="Os relatórios com as reclamações da comunidade que enviamos aos responsáveis. Baixe e confira o que foi cobrado, para quem e quando." />
@endsection

@section('content')
<div class="container-page py-8 sm:py-12">
    @if($batches->isEmpty())
        <x-empty-state icon="file" title="Nenhum relatório publicado ainda" description="Assim que a equipe enviar um relatório aos responsáveis e publicá-lo aqui, ele ficará disponível para download." />
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($batches as $b)
                <article class="card card-hover flex flex-col overflow-hidden">
                    <div class="flex items-center gap-3 bg-brand-700 px-5 py-4 text-white">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15"><x-icon name="file" class="h-6 w-6 text-gold-300" /></span>
                        <p class="line-clamp-2 text-sm font-semibold leading-snug">{{ $b->report->title }}</p>
                    </div>
                    <dl class="flex-1 space-y-3 p-5 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Enviado para</dt>
                            <dd class="mt-0.5 font-bold text-ink">{{ $b->recipient->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Data do envio</dt>
                            <dd class="mt-0.5 font-bold text-ink">{{ $b->sent_at->format('d/m/Y') }}</dd>
                        </div>
                    </dl>
                    <div class="p-5 pt-0">
                        <a href="{{ route('accountability.download', $b) }}" class="btn-primary w-full"><x-icon name="download" class="h-4 w-4" /> Baixar relatório (PDF)</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $batches->links() }}</div>
    @endif
    <p class="mt-8 text-center text-xs text-muted">Os relatórios não contêm dados pessoais dos moradores (LGPD).</p>
</div>
@endsection

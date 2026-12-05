@extends('layouts.public', ['title' => 'Reclamação '.$complaint->protocol, 'noindex' => true])

@section('content')
@php $full = $full ?? false; @endphp
@php $steps = [\App\Enums\ComplaintStatus::Received, \App\Enums\ComplaintStatus::InAnalysis, \App\Enums\ComplaintStatus::Organizing, \App\Enums\ComplaintStatus::Forwarded, \App\Enums\ComplaintStatus::InResolution, \App\Enums\ComplaintStatus::Resolved]; @endphp
<div class="container-page py-5 sm:py-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ ($owner ?? false) ? route('my-complaints.index') : route('tracking.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-brand-700"><x-icon name="arrow-left" class="h-4 w-4" /> Voltar</a>
        @unless($owner ?? false)
            <form method="POST" action="{{ route('tracking.forget') }}">@csrf<button class="btn-ghost btn-sm"><x-icon name="logout" class="h-4 w-4" /> Encerrar acompanhamento</button></form>
        @endunless
    </div>

    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <article class="card p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-surface px-2.5 py-1 font-mono text-sm font-bold">{{ $complaint->protocol }}</span>
                    <x-status-badge :status="$complaint->status" />
                </div>
                @if($full)
                    <h1 class="mt-4 text-2xl font-extrabold sm:text-3xl">{{ $complaint->title }}</h1>
                @else
                    <h1 class="mt-4 text-2xl font-extrabold sm:text-3xl">Andamento da reclamação</h1>
                @endif
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    @if($full || ! $complaint->is_sensitive)
                        <div><dt class="text-muted">Assunto</dt><dd class="font-semibold">{{ $complaint->category->name }}</dd></div>
                    @endif
                    <div><dt class="text-muted">Registrada em</dt><dd class="font-semibold">{{ $complaint->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-muted">Frequência</dt><dd class="font-semibold">{{ $complaint->frequency->label() }}</dd></div>
                    @if($full && $complaint->fullAddress())<div><dt class="text-muted">Localização</dt><dd class="font-semibold">{{ $complaint->fullAddress() }}</dd></div>@endif
                </dl>
                @if($full)
                <div class="mt-6 border-t border-line pt-6">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Descrição</h2>
                    <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed">{{ $complaint->description }}</p>
                </div>
                @if($complaint->attachments->isNotEmpty())
                    <div class="mt-6 border-t border-line pt-6">
                        <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Evidências enviadas</h2>
                        <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach($complaint->attachments as $a)
                                <li><a href="{{ route('attachments.show', $a) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl border border-line p-2.5 hover:bg-surface">
                                    @if($a->isImage())<img src="{{ route('attachments.show', $a) }}" alt="" class="h-12 w-12 rounded-lg object-cover">@else<span class="flex h-12 w-12 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon :name="['video' => 'video', 'audio' => 'mic', 'document' => 'file'][$a->type] ?? 'file'" /></span>@endif
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $a->original_name }}</span><span class="text-xs text-muted">{{ $a->typeLabel() }} · {{ $a->humanSize() }}</span></span>
                                </a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @else
                    <p class="mt-6 flex gap-2 rounded-xl bg-surface p-3 text-sm text-muted"><x-icon name="lock" class="h-4 w-4 shrink-0 text-brand-500" /> Por privacidade, o texto da reclamação e os anexos não aparecem na consulta por protocolo.</p>
                @endif
            </article>

            @if($complaint->responses->isNotEmpty())
                <section class="card p-6 sm:p-8" aria-labelledby="respostas">
                    <h2 id="respostas" class="text-lg font-bold">Respostas dos responsáveis</h2>
                    <ul class="mt-4 space-y-4">
                        @foreach($complaint->responses as $r)
                            <li class="rounded-xl border border-line p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2"><strong>{{ $r->recipient->name }}</strong><x-badge :tone="$r->classification->tone()">{{ $r->classification->label() }}</x-badge></div>
                                <p class="mt-2 text-sm">{{ $r->public_summary }}</p>
                                <p class="mt-2 text-xs text-muted">Recebida em {{ $r->received_at->format('d/m/Y') }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="card p-6 sm:p-8" aria-labelledby="historico">
                <h2 id="historico" class="text-lg font-bold">Histórico de movimentações</h2>
                <div class="mt-6"><x-timeline :items="$complaint->publicHistories->sortByDesc('id')->values()" /></div>
            </section>
        </div>

        <aside class="space-y-6">
            <div class="card p-6">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Andamento</h2>
                @php $current = $complaint->status; @endphp
                @if(in_array($current, [\App\Enums\ComplaintStatus::Unresolved, \App\Enums\ComplaintStatus::Archived], true))
                    <p class="mt-4 text-sm">Esta reclamação está <strong>{{ mb_strtolower($current->label()) }}</strong>. Veja o histórico para mais detalhes.</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach($steps as $s)
                            @php $done = $current->step() >= $s->step(); @endphp
                            <li class="flex items-center gap-3 text-sm {{ $done ? 'font-semibold text-ink' : 'text-muted' }}">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $done ? 'bg-brand-500 text-white' : 'bg-gray-100' }}">@if($done)<x-icon name="check" class="h-3.5 w-3.5" stroke="3" />@endif</span>
                                {{ $s->label() }}
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="card p-6">
                <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Encaminhamentos</h2>
                @forelse($publicForwardings as $f)
                    <div class="mt-4 flex gap-3 text-sm">
                        <x-icon name="send" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500" />
                        <div><p class="font-semibold">{{ $f['recipient'] }}</p><p class="text-xs text-muted">Enviado em {{ $f['sent_at']?->format('d/m/Y') }} · {{ $f['status']->label() }}</p></div>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-muted">Ainda não encaminhada. Assim que for enviada a algum órgão, aparecerá aqui.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-brand-50 p-5 text-sm text-brand-900">
                <p class="flex gap-2"><x-icon name="lock" class="h-4 w-4 shrink-0" /> {{ $full ? 'Somente você vê o texto e os anexos da reclamação.' : 'Esta consulta mostra só o andamento.' }} Informações internas da equipe e dados pessoais nunca são exibidos.</p>
            </div>
        </aside>
    </div>
</div>
@endsection

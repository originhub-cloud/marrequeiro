@extends('layouts.public', ['title' => $post->title, 'description' => \Illuminate\Support\Str::limit($post->description, 155), 'ogImage' => $post->coverUrl(), 'ogType' => 'article'])

@push('head') @vite('resources/js/map.js') @endpush

@section('content')
<div class="container-page py-8 sm:py-10">
    <a href="{{ $post->solution_stage === \App\Enums\SolutionStage::Verified ? route('results.index') : route('community.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-brand-700"><x-icon name="arrow-left" class="h-4 w-4" /> Voltar</a>

    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        <article class="space-y-6 lg:col-span-2">
            <div class="card overflow-hidden">
                @php $general = $post->images->where('kind', 'general'); @endphp
                @if($general->isNotEmpty())
                    <div x-data="{ i: 0, n: {{ $general->count() }} }" class="relative bg-ink">
                        @foreach($general->values() as $idx => $img)
                            <img x-show="i === {{ $idx }}" @if($idx) x-cloak @endif src="{{ $img->url() }}" alt="{{ $img->caption ?: 'Foto da demanda: '.$post->title }}" class="aspect-[16/9] w-full object-cover">
                        @endforeach
                        @if($general->count() > 1)
                            <button type="button" @click="i = (i - 1 + n) % n" class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow" aria-label="Foto anterior"><x-icon name="chevron-left" /></button>
                            <button type="button" @click="i = (i + 1) % n" class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow" aria-label="Próxima foto"><x-icon name="chevron-right" /></button>
                        @endif
                    </div>
                @endif
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wide" style="color: {{ $post->category->color }}">{{ $post->category->name }}</span>
                        <x-status-badge :status="$post->status" />
                        @if($post->solution_stage !== \App\Enums\SolutionStage::None)<x-badge :tone="$post->solution_stage->tone()">{{ $post->solution_stage->label() }}</x-badge>@endif
                    </div>
                    <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">{{ $post->title }}</h1>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted">
                        @if($post->region)<span class="flex items-center gap-1.5"><x-icon name="pin" class="h-4 w-4" /> {{ $post->region }}</span>@endif
                        <span class="flex items-center gap-1.5"><x-icon name="calendar" class="h-4 w-4" /> Publicada em {{ $post->published_at->format('d/m/Y') }}</span>
                    </div>
                    <p class="mt-6 whitespace-pre-line text-[15px] leading-relaxed">{{ $post->description }}</p>
                </div>
            </div>

            @php $before = $post->images->where('kind', 'before'); $after = $post->images->where('kind', 'after'); @endphp
            @if($post->solution_stage !== \App\Enums\SolutionStage::None)
                <section class="card p-6 sm:p-8" aria-labelledby="solucao">
                    <h2 id="solucao" class="flex items-center gap-2 text-lg font-bold"><x-icon name="check-circle" class="text-brand-600" /> Solução</h2>
                    <x-badge class="mt-3" :tone="$post->solution_stage->tone()">{{ $post->solution_stage->label() }}</x-badge>
                    @if($post->solution_description)<p class="mt-3 whitespace-pre-line text-sm leading-relaxed">{{ $post->solution_description }}</p>@endif
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        @if($post->solvedBy)<div><dt class="text-muted">Órgão responsável</dt><dd class="font-semibold">{{ $post->solvedBy->name }}</dd></div>@endif
                        @if($post->solved_on)<div><dt class="text-muted">Data da solução</dt><dd class="font-semibold">{{ $post->solved_on->format('d/m/Y') }}</dd></div>@endif
                        @if($post->verified_at)<div><dt class="text-muted">Verificada em</dt><dd class="font-semibold">{{ $post->verified_at->format('d/m/Y') }}</dd></div>@endif
                    </dl>
                    @if($before->isNotEmpty() || $after->isNotEmpty())
                        <div class="mt-6 grid gap-4 sm:grid-cols-2">
                            <div><p class="mb-2 text-xs font-bold uppercase text-muted">Antes</p>@forelse($before as $img)<img src="{{ $img->url() }}" alt="Antes" class="mb-2 aspect-[4/3] w-full rounded-xl object-cover">@empty<p class="text-sm text-muted">Sem foto.</p>@endforelse</div>
                            <div><p class="mb-2 text-xs font-bold uppercase text-brand-600">Depois</p>@forelse($after as $img)<img src="{{ $img->url() }}" alt="Depois" class="mb-2 aspect-[4/3] w-full rounded-xl object-cover">@empty<p class="text-sm text-muted">Sem foto.</p>@endforelse</div>
                        </div>
                    @endif
                </section>
            @endif

            <section class="card p-6 sm:p-8" aria-labelledby="atualizacoes">
                <h2 id="atualizacoes" class="text-lg font-bold">Histórico público de atualizações</h2>
                @if($post->updates->isEmpty())
                    <p class="mt-3 text-sm text-muted">Nenhuma atualização ainda.</p>
                @else
                    <ol class="mt-6 space-y-5 border-l-2 border-brand-100 pl-6">
                        @foreach($post->updates as $u)
                            <li class="relative">
                                <span class="absolute -left-[31px] top-1 h-3 w-3 rounded-full bg-brand-500 ring-4 ring-white" aria-hidden="true"></span>
                                <time class="text-xs text-muted">{{ $u->created_at->format('d/m/Y H:i') }}</time>
                                @if($u->status)<x-status-badge class="ml-2" :status="$u->status" />@endif
                                <p class="mt-1 whitespace-pre-line text-sm">{{ $u->body }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </article>

        <aside class="space-y-6">
            <div class="card p-6 lg:sticky lg:top-24" x-data="{ supported: @js($supported), count: {{ $post->supports_count }}, busy: false, msg: '' }">
                <p class="text-4xl font-extrabold text-ink font-display" x-text="count">{{ $post->supports_count }}</p>
                <p class="text-sm text-muted">{{ $post->supports_count === 1 ? 'morador apoia' : 'moradores apoiam' }} esta demanda</p>
                @auth
                    <form method="POST" action="{{ route('community.support', $post) }}" class="mt-5"
                          @submit.prevent="busy = true; fetch(supported ? '{{ route('community.unsupport', $post) }}' : '{{ route('community.support', $post) }}', { method: supported ? 'DELETE' : 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(r => r.json()).then(d => { supported = d.supported; count = d.count; msg = d.message; }).finally(() => busy = false)">
                        @csrf
                        <button type="submit" :disabled="busy" class="btn btn-lg w-full" :class="supported ? 'border border-brand-500 bg-brand-50 text-brand-700 hover:bg-brand-100' : 'bg-brand-500 text-white hover:bg-brand-600'" :aria-pressed="supported">
                            <x-icon name="hand" />
                            <span x-text="supported ? 'Você apoia · remover apoio' : 'Esse problema também acontece comigo'">Esse problema também acontece comigo</span>
                        </button>
                    </form>
                    <p class="mt-2 text-center text-xs text-brand-700" x-show="msg" x-text="msg" role="status"></p>
                @else
                    <p class="mt-5 rounded-xl bg-surface p-3 text-center text-xs text-muted">O apoio é registrado por moradores com cadastro na plataforma. Também passa por isso? <a class="font-semibold text-brand-600 underline" href="{{ route('complaints.create') }}">Faça sua reclamação</a>: ela fortalece esta demanda.</p>
                @endauth
                <p class="mt-4 flex gap-2 text-xs text-muted"><x-icon name="eye-off" class="h-4 w-4 shrink-0" /> Os nomes dos apoiadores não são divulgados.</p>
            </div>

            @if($post->latitude && $post->longitude)
                <div class="card overflow-hidden">
                    <div class="h-56" data-map-view data-point="{{ json_encode(['lat' => $post->latitude, 'lng' => $post->longitude, 'zoom' => 16, 'color' => $post->category->color, 'radius' => 120]) }}" role="img" aria-label="Área aproximada da demanda no mapa"></div>
                    <p class="p-3 text-xs text-muted">Área aproximada, para preservar a privacidade dos moradores.</p>
                </div>
            @endif

            @if($related->isNotEmpty())
                <div class="card p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-muted">Demandas relacionadas</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach($related as $r)<li><a href="{{ route('community.show', $r) }}" class="text-sm font-semibold hover:text-brand-700">{{ $r->title }}</a><p class="text-xs text-muted">{{ $r->region }} · {{ $r->supports_count }} apoios</p></li>@endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection

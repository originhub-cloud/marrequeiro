@extends('layouts.admin', ['title' => $complaint->title])

@section('content')
@use('App\Enums\ComplaintStatus')
@php
    $resolved = $complaint->status === ComplaintStatus::Resolved;
    $post = $complaint->communityPosts->first();
    $images = $complaint->attachments->filter->isImage()->values();
@endphp
<x-admin.header :title="$complaint->title" :back="route('admin.complaints.index')">
    @can('delete', $complaint)
        <x-admin.delete-button :action="route('admin.complaints.destroy', $complaint)" :small="false"
            confirm="Excluir esta reclamação? As evidências e os dados pessoais serão apagados. Esta ação não pode ser desfeita." />
    @endcan
</x-admin.header>

<div class="mb-6 flex flex-wrap items-center gap-2">
    <span class="rounded-lg bg-white px-2.5 py-1 font-mono text-sm font-bold ring-1 ring-line">{{ $complaint->protocol }}</span>
    <x-status-badge :status="$complaint->status" />
    @if($complaint->is_sensitive)<x-badge tone="red"><x-icon name="lock" class="h-3 w-3" /> Sensível</x-badge>@endif
    @if($complaint->is_anonymous)<x-badge tone="gray">Anônima</x-badge>@endif
    @php $sensitiveTopic = $complaint->is_sensitive || $complaint->category->is_sensitive; @endphp
    @if($sensitiveTopic)
        <x-badge tone="gray"><x-icon name="eye-off" class="h-3 w-3" /> Fora do mural (assunto sensível)</x-badge>
    @elseif($complaint->mural_approved_at && $complaint->canGoToMural())
        <x-badge tone="green"><x-icon name="eye" class="h-3 w-3" /> No mural</x-badge>
    @elseif($complaint->canGoToMural())
        <x-badge tone="amber"><x-icon name="clock" class="h-3 w-3" /> Aguardando aprovação para o mural</x-badge>
    @endif
    @can('publish', $complaint)
        @if($complaint->mural_approved_at)
            <form method="POST" action="{{ route('admin.complaints.mural', $complaint) }}" class="ml-auto" data-confirm="Retirar esta reclamação do mural público?">@csrf
                <button class="btn-secondary btn-sm"><x-icon name="eye-off" class="h-4 w-4" /> Retirar do mural</button>
            </form>
        @elseif($complaint->canGoToMural())
            <form method="POST" action="{{ route('admin.complaints.mural', $complaint) }}" class="ml-auto"
                  data-confirm="Aprovar para o mural? O título, a descrição e as fotos (sem nome nem contatos) ficarão públicos. Confira se o texto não acusa pessoas nem traz dados pessoais.">@csrf
                <button class="btn-green btn-sm"><x-icon name="check" class="h-4 w-4" /> Aprovar para o mural</button>
            </form>
        @endif
    @endcan
</div>

<div class="grid gap-6 xl:grid-cols-3">
    {{-- A reclamação --}}
    <div class="space-y-6 xl:col-span-2">
        <section class="card p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Assunto</dt><dd class="font-semibold">{{ $complaint->category->name }}</dd></div>
                <div><dt class="text-muted">Registrada em</dt><dd class="font-semibold">{{ $complaint->created_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-muted">Frequência</dt><dd class="font-semibold">{{ $complaint->frequency->label() }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-muted">Quem registrou</dt><dd class="font-semibold">
                    @if($complaint->personal_data_purged_at) Dados pessoais removidos (LGPD)
                    @elseif($complaint->is_anonymous) Anônimo
                    @elseif($canSeePersonal) {{ $complaint->reporter_name ?: '-' }}
                    @else Identificada (sem permissão para ver o nome)
                    @endif
                </dd></div>
            </dl>
            <h2 class="mt-6 text-sm font-bold uppercase tracking-wide text-muted">Descrição</h2>
            <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed">{{ $complaint->description }}</p>
        </section>

        @if($complaint->attachments->isNotEmpty())
            <section class="card p-6" aria-labelledby="ev">
                <h2 id="ev" class="font-bold">Arquivos enviados ({{ $complaint->attachments->count() }})</h2>
                <p class="mt-1 text-xs text-muted">As fotos entram como anexos no PDF dos relatórios. Na revisão do relatório é possível retirá-las.</p>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach($complaint->attachments as $a)
                        <li class="overflow-hidden rounded-xl border border-line">
                            @if($a->isImage())
                                <a href="{{ route('attachments.show', $a) }}" target="_blank" rel="noopener"><img src="{{ route('attachments.show', $a) }}" alt="{{ $a->original_name }}" class="aspect-video w-full bg-surface object-cover" loading="lazy"></a>
                            @elseif($a->type === 'video')
                                <video controls preload="metadata" class="aspect-video w-full bg-ink"><source src="{{ route('attachments.show', $a) }}" type="{{ $a->mime_type }}">Seu navegador não reproduz este vídeo.</video>
                            @elseif($a->type === 'audio')
                                <div class="bg-surface p-4"><audio controls preload="metadata" class="w-full"><source src="{{ route('attachments.show', $a) }}" type="{{ $a->mime_type }}"></audio></div>
                            @else
                                <div class="flex aspect-video items-center justify-center bg-surface text-muted"><x-icon name="file" class="h-10 w-10" /></div>
                            @endif
                            <div class="flex items-center justify-between gap-2 p-3">
                                <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $a->original_name }}</p><p class="text-xs text-muted">{{ $a->typeLabel() }} · {{ $a->humanSize() }}</p></div>
                                <div class="flex shrink-0 gap-1">
                                    <a href="{{ route('attachments.show', [$a, 'download' => 1]) }}" class="btn-ghost btn-sm px-2" title="Baixar"><x-icon name="download" class="h-4 w-4" /><span class="sr-only">Baixar</span></a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- Status --}}
    <aside class="space-y-6">
        <section class="card p-5" aria-labelledby="st">
            <h2 id="st" class="font-bold">Status</h2>
            <p class="mt-1 text-sm text-muted">Atual: <strong class="text-ink">{{ $complaint->status->label() }}</strong></p>
            @can('updateStatus', $complaint)
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach([[ComplaintStatus::Forwarded, 'send', 'Encaminhada'], [ComplaintStatus::Resolved, 'check-circle', 'Resolvida']] as [$status, $icon, $label])
                        @php $current = $complaint->status === $status; @endphp
                        <form method="POST" action="{{ route('admin.complaints.status', $complaint) }}">@csrf
                            <input type="hidden" name="status" value="{{ $status->value }}">
                            <button @disabled($current) class="btn w-full flex-col gap-1 py-3 {{ $current ? ($status === ComplaintStatus::Resolved ? 'bg-leaf-500 text-white' : 'bg-brand-600 text-white') : 'border border-line bg-white text-ink hover:bg-surface' }}">
                                <x-icon :name="$icon" class="h-5 w-5" /> {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-muted">O morador acompanha a mudança de status pelo protocolo.</p>
            @endcan
        </section>

        @can('publish', $complaint)
            @php
                $isResult = $post && $post->solution_stage === \App\Enums\SolutionStage::Verified;
                $isFeatured = $post && $post->is_published && $post->is_featured && ! $isResult;
                $hasErrors = $errors->hasAny(['title', 'description', 'reviewed', 'solution_description']);
            @endphp
            <section class="card p-5 {{ $resolved ? 'border-leaf-500/40' : '' }}" aria-labelledby="pub" x-data="{ open: {{ $hasErrors ? 'true' : 'false' }} }">
                @if($resolved)
                    <h2 id="pub" class="flex items-center gap-2 font-bold"><x-icon name="check-circle" class="h-5 w-5 text-leaf-600" /> Resolução</h2>
                @else
                    <h2 id="pub" class="flex items-center gap-2 font-bold"><x-icon name="home" class="h-5 w-5 text-brand-600" /> Página inicial</h2>
                @endif

                @if($isResult || ($isFeatured && ! $resolved))
                    <p class="mt-2 text-sm text-muted">{{ $isResult ? 'Já publicada nas resoluções.' : 'Publicada em Demandas em destaque, na página inicial.' }}</p>
                    <div class="mt-3 grid gap-2">
                        <a href="{{ route('community.show', $post) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" class="h-4 w-4" /> Ver no site</a>
                        <a href="{{ route('admin.community.edit', $post) }}" class="btn-ghost btn-sm"><x-icon name="edit" class="h-4 w-4" /> Editar publicação</a>
                    </div>
                    @if($images->isNotEmpty() && $post->images()->doesntExist())
                        <form method="POST" action="{{ route('admin.complaints.publish-images', $complaint) }}" class="mt-2" data-confirm="As fotos ficarão públicas no site. Confira se não há rostos, placas ou dados pessoais. Continuar?">@csrf
                            <button class="btn-secondary btn-sm w-full"><x-icon name="image" class="h-4 w-4" /> Exibir as fotos na publicação</button>
                        </form>
                    @endif
                @else
                    @if($isFeatured)
                        <p class="mt-2 text-sm text-muted">Está em Demandas em destaque. Ao publicar nas resoluções, ela passa para a página Resultados.</p>
                    @endif
                    <button type="button" x-show="!open" @click="open = true" class="{{ $resolved ? 'btn-green' : 'btn-primary' }} mt-3 w-full">
                        <x-icon name="megaphone" class="h-4 w-4" /> {{ $resolved ? 'Publicar nas resoluções' : 'Publicar na página inicial' }}
                    </button>
                    <form x-cloak x-show="open" method="POST" action="{{ $resolved ? route('admin.complaints.publish-result', $complaint) : route('admin.complaints.publish-featured', $complaint) }}" class="mt-3 space-y-3" data-loading>
                        @csrf
                        <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Este texto ficará <strong>público</strong> {{ $resolved ? 'na página Resultados' : 'em Demandas em destaque, na página inicial' }}. Retire nomes, telefones, endereços de pessoas e qualquer acusação.</p>
                        <x-field name="title" label="Título público" :value="$post->title ?? $complaint->title" required maxlength="160" />
                        <x-field name="description" label="O problema" type="textarea" rows="4" :value="$post->description ?? $complaint->description" required maxlength="5000" />
                        @if($resolved)
                            <x-field name="solution_description" label="Como foi resolvido (opcional)" type="textarea" rows="3" maxlength="5000" placeholder="Ex.: A prefeitura trocou as lâmpadas da rua." />
                        @endif
                        @if($images->isNotEmpty())
                            <div class="rounded-xl border border-line p-3">
                                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="with_images" value="0"><input type="checkbox" name="with_images" value="1" class="checkbox mt-0.5" checked> Exibir {{ $images->count() === 1 ? 'a foto' : 'as '.min(4, $images->count()).' fotos' }} da reclamação no card</label>
                                <div class="mt-2 flex gap-2">@foreach($images->take(4) as $img)<img src="{{ route('attachments.show', $img) }}" alt="" class="h-12 w-12 rounded-lg object-cover">@endforeach</div>
                                <p class="mt-1 text-xs text-muted">Confira se não há rostos, placas ou dados pessoais.</p>
                            </div>
                        @endif
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="reviewed" value="1" class="checkbox mt-0.5" required> Revisei: o texto não tem dados pessoais.</label>
                        @error('reviewed')<p class="error">{{ $message }}</p>@enderror
                        <div class="flex gap-2">
                            <button class="{{ $resolved ? 'btn-green' : 'btn-primary' }} flex-1"><x-icon name="megaphone" class="h-4 w-4" /> Publicar</button>
                            <button type="button" @click="open = false" class="btn-ghost">Cancelar</button>
                        </div>
                    </form>
                @endif
            </section>
        @endcan
    </aside>
</div>
@endsection

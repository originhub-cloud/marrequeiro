@extends('layouts.admin', ['title' => $post->exists ? 'Editar publicação' : 'Nova publicação'])


@section('content')
<x-admin.header :title="$post->exists ? 'Editar publicação do mural' : 'Nova publicação no mural'" :back="route('admin.community.index')">
    @if($post->exists && $post->is_published)<a href="{{ route('community.show', $post) }}" target="_blank" class="btn-secondary"><x-icon name="external" class="h-4 w-4" /> Ver no site</a>@endif
    @if($post->exists)<x-admin.delete-button :action="route('admin.community.destroy', $post)" :small="false" label="Remover" confirm="Remover esta publicação do mural?" />@endif
</x-admin.header>

@if($source)
    <div class="mb-6 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <x-icon name="alert" class="h-5 w-5 shrink-0" />
        <div>
            <p class="font-semibold">Origem: {{ $source instanceof \App\Models\Complaint ? 'reclamação '.$source->protocol : 'demanda coletiva '.$source->code }}</p>
            <p>O texto foi copiado para revisão. <strong>Antes de publicar</strong>, remova nomes, telefones, números de casas, placas de veículos, acusações pessoais e qualquer informação que identifique vítimas ou denunciantes.</p>
            @if($source->is_sensitive ?? false)<p class="mt-1 font-bold text-red-700">Atenção: a reclamação de origem é SENSÍVEL. Avalie com cuidado se ela deve ser publicada.</p>@endif
        </div>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.community.update', $post) : route('admin.community.store') }}" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    @if($post->exists) @method('PUT') @endif
    <input type="hidden" name="complaint_id" value="{{ $post->complaint_id }}">
    <input type="hidden" name="collective_demand_id" value="{{ $post->collective_demand_id }}">

    <div class="card space-y-5 p-6 xl:col-span-2">
        <x-field name="title" label="Título público" :value="$post->title" required maxlength="160" />
        <x-field name="description" label="Descrição pública" type="textarea" rows="6" :value="$post->description" required maxlength="5000" />
        <div class="grid gap-5 sm:grid-cols-3">
            <x-field name="complaint_category_id" label="Categoria" type="select" :options="$categories->pluck('name', 'id')" :value="$post->complaint_category_id" required />
            <x-field name="region" label="Região (opcional)" :value="$post->region" maxlength="120" />
            <x-field name="status" label="Status público" type="select" :options="\App\Enums\ComplaintStatus::options()" :value="$post->status?->value" required :placeholder="false" />
        </div>

        @if($attachments->isNotEmpty())
            <fieldset>
                <legend class="label">Fotos das evidências para publicar</legend>
                <p class="hint mb-3">Selecione apenas fotos sem pessoas identificáveis, placas ou dados pessoais. Metadados e GPS são removidos automaticamente.</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach($attachments as $a)
                        <label class="group relative block cursor-pointer overflow-hidden rounded-xl border-2 border-transparent has-[:checked]:border-brand-500">
                            <img src="{{ route('attachments.show', $a) }}" alt="{{ $a->original_name }}" class="aspect-square w-full object-cover" loading="lazy">
                            <input type="checkbox" name="attachment_ids[]" value="{{ $a->id }}" class="checkbox absolute left-2 top-2 bg-white">
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @unless($post->exists)
            <div>
                <label for="images" class="label">Enviar outras fotos (opcional)</label>
                <input id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="input py-2">
                @error('images.*')<p class="error">{{ $message }}</p>@enderror
            </div>
        @endunless
    </div>

    <div class="space-y-6">
        <div class="card space-y-4 p-5">
            <h2 class="font-bold">Publicação</h2>
            <x-field name="is_published" type="checkbox" label="Publicar no mural da comunidade" :value="$post->is_published" />
            <x-field name="is_featured" type="checkbox" label="Destacar na página inicial" :value="$post->is_featured" />
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                <x-field name="moderation_checked" type="checkbox" label="Revisei: não há dados pessoais, acusações a pessoas, identificação de vítimas ou informações sensíveis." :value="$post->exists && $post->is_published" />
            </div>
            <button class="btn-primary w-full">{{ $post->exists ? 'Salvar alterações' : 'Salvar publicação' }}</button>
            @if($post->exists)<p class="text-xs text-muted">{{ $post->supports_count }} apoios · {{ $post->is_published ? 'publicada em '.$post->published_at?->format('d/m/Y') : 'não publicada' }}</p>@endif
        </div>
    </div>
</form>

@if($post->exists)
<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="card p-6 xl:col-span-2" aria-labelledby="img">
        <h2 id="img" class="font-bold">Fotos publicadas</h2>
        @if($post->images->isEmpty())
            <p class="mt-2 text-sm text-muted">Nenhuma foto.</p>
        @else
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach($post->images as $img)
                    <li class="overflow-hidden rounded-xl border border-line">
                        <img src="{{ $img->url() }}" alt="" class="aspect-square w-full object-cover">
                        <div class="flex items-center justify-between p-2"><x-badge :tone="$img->kind === 'after' ? 'green' : ($img->kind === 'before' ? 'amber' : 'gray')" :dot="false">{{ $img->kindLabel() }}</x-badge>
                            <form method="POST" action="{{ route('admin.community.images.destroy', [$post, $img]) }}" data-confirm="Remover esta foto?">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" aria-label="Remover foto"><x-icon name="trash" class="h-4 w-4" /></button></form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.community.images.store', $post) }}" class="mt-5 grid gap-3 border-t border-line pt-5 sm:grid-cols-4" data-loading>
            @csrf
            <div class="sm:col-span-2"><label for="image" class="label">Nova foto</label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="input py-2"></div>
            <div><label for="kind" class="label">Tipo</label><select id="kind" name="kind" class="input"><option value="general">Foto da demanda</option><option value="before">Antes</option><option value="after">Depois</option></select></div>
            <div><label for="caption" class="label">Legenda</label><input id="caption" name="caption" maxlength="255" class="input"></div>
            <label class="flex items-start gap-2 text-sm sm:col-span-3"><input type="checkbox" name="confirm_no_personal_data" value="1" class="checkbox mt-0.5" required> A imagem não expõe pessoas identificáveis, placas ou dados pessoais.</label>
            <button class="btn-secondary self-end"><x-icon name="upload" class="h-4 w-4" /> Enviar</button>
        </form>
    </section>

    <section class="card p-6" aria-labelledby="upd">
        <h2 id="upd" class="font-bold">Atualização pública</h2>
        <form method="POST" action="{{ route('admin.community.updates', $post) }}" class="mt-3 space-y-3" data-loading>
            @csrf
            <textarea name="body" rows="3" required maxlength="2000" class="input" placeholder="Ex.: Ofício entregue à Secretaria de Infraestrutura." aria-label="Texto da atualização"></textarea>
            <select name="status" class="input" aria-label="Novo status (opcional)"><option value="">Manter status</option>@foreach(\App\Enums\ComplaintStatus::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            <button class="btn-secondary w-full">Publicar atualização</button>
        </form>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach($post->updates->take(5) as $u)<li class="rounded-xl bg-surface p-3"><p>{{ $u->body }}</p><p class="mt-1 text-xs text-muted">{{ $u->created_at->format('d/m/Y H:i') }}</p></li>@endforeach
        </ul>
    </section>

    <section class="card p-6 xl:col-span-3" aria-labelledby="sol">
        <h2 id="sol" class="flex items-center gap-2 font-bold"><x-icon name="check-circle" class="h-5 w-5 text-brand-600" /> Prestação de contas: solução</h2>
        <p class="mt-1 text-sm text-muted">Não considere um problema solucionado só porque um órgão prometeu resolver. Apenas <strong>soluções verificadas</strong> aparecem em “Resultados e Conquistas”.</p>
        <form method="POST" action="{{ route('admin.community.solution', $post) }}" class="mt-5 grid gap-5 lg:grid-cols-4" x-data="{ stage: '{{ old('solution_stage', $post->solution_stage->value) }}' }" data-loading>
            @csrf
            <div>
                <label for="solution_stage" class="label">Estágio da solução</label>
                <select id="solution_stage" name="solution_stage" x-model="stage" class="input">@foreach(\App\Enums\SolutionStage::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            </div>
            <x-field name="solved_on" label="Data da solução" type="date" :value="$post->solved_on?->toDateString()" max="{{ now()->toDateString() }}" />
            <x-field name="solved_by_recipient_id" label="Órgão responsável" type="select" :options="($recipients ?? collect())->pluck('name', 'id')" :value="$post->solved_by_recipient_id" placeholder="Não informado" />
            <div class="lg:col-span-4"><x-field name="solution_description" label="Descrição da solução" type="textarea" rows="3" :value="$post->solution_description" /></div>
            <div x-show="stage === 'verified'" x-cloak class="rounded-xl border border-brand-200 bg-brand-50 p-3 lg:col-span-3">
                <x-field name="verification_confirmed" type="checkbox" label="Confirmo que a equipe comprovou a solução (vistoria no local, fotos de antes e depois ou confirmação dos moradores)." />
            </div>
            <div class="lg:col-span-1 lg:self-end"><button class="btn-primary w-full">Salvar solução</button></div>
        </form>
        @if($post->verified_at)<p class="mt-3 text-xs text-muted">Verificada em {{ $post->verified_at->format('d/m/Y H:i') }}.</p>@endif
    </section>
</div>
@endif
@endsection

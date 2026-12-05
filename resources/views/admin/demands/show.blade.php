@extends('layouts.admin', ['title' => $demand->code])

@section('content')
<x-admin.header :title="$demand->title" :back="route('admin.demands.index')">
    @can('complaints.publish')
        <a href="{{ route('admin.community.create', ['demand' => $demand->id]) }}" class="btn-secondary"><x-icon name="megaphone" class="h-4 w-4" /> Publicar no mural</a>
    @endcan
    @can('forwardings.manage')
        <a href="{{ route('admin.forwardings.create', ['demand' => $demand->id]) }}" class="btn-secondary"><x-icon name="send" class="h-4 w-4" /> Encaminhar</a>
    @endcan
    <a href="{{ route('admin.demands.edit', $demand) }}" class="btn-secondary"><x-icon name="edit" class="h-4 w-4" /> Editar</a>
    <x-admin.delete-button :action="route('admin.demands.destroy', $demand)" :small="false" confirm="Excluir a demanda coletiva? As reclamações originais serão preservadas." />
</x-admin.header>

<div class="mb-6 flex flex-wrap gap-2">
    <span class="rounded-lg bg-white px-2.5 py-1 font-mono text-sm font-bold ring-1 ring-line">{{ $demand->code }}</span>
    <x-status-badge :status="$demand->status" />
    <x-badge :tone="$demand->priority->tone()">Prioridade {{ mb_strtolower($demand->priority->label()) }}</x-badge>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <x-stat-card label="Reclamações vinculadas" :value="$complaints->count()" icon="inbox" />
            <x-stat-card label="Moradores afetados" :value="$demand->affected_residents" icon="users" tone="indigo" />
            <x-stat-card label="Publicações no mural" :value="$demand->communityPosts->count()" icon="megaphone" tone="amber" class="col-span-2 sm:col-span-1" />
        </div>
        <section class="card p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Categoria</dt><dd class="font-semibold">{{ $demand->category->name }}</dd></div>
                <div><dt class="text-muted">Localização</dt><dd class="font-semibold">{{ collect([$demand->street, $demand->region])->filter()->implode(', ') ?: '-' }}</dd></div>
                <div><dt class="text-muted">Criada por</dt><dd class="font-semibold">{{ $demand->creator?->name ?? '-' }} em {{ $demand->created_at->format('d/m/Y') }}</dd></div>
            </dl>
            <p class="mt-5 whitespace-pre-line text-[15px] leading-relaxed">{{ $demand->description }}</p>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 class="font-bold">Reclamações vinculadas</h2></div>
            @if($complaints->isEmpty())
                <p class="p-6 text-sm text-muted">Nenhuma reclamação vinculada ainda.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach($complaints as $c)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                            <a href="{{ route('admin.complaints.show', $c) }}" class="min-w-0 flex-1 hover:text-brand-700"><span class="font-mono text-xs">{{ $c->protocol }}</span> · <span class="font-semibold">{{ $c->title }}</span><span class="block text-xs text-muted">{{ $c->street }} · {{ $c->region }} · {{ $c->created_at->format('d/m/Y') }}</span></a>
                            <x-status-badge :status="$c->status" />
                            <form method="POST" action="{{ route('admin.demands.detach', [$demand, $c]) }}" data-confirm="Desvincular {{ $c->protocol }} desta demanda?">@csrf @method('DELETE')
                                <button class="btn-ghost btn-sm px-2 text-red-600" title="Desvincular"><x-icon name="x" class="h-4 w-4" /><span class="sr-only">Desvincular</span></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('admin.demands.attach', $demand) }}" class="border-t border-line bg-surface p-5">
                @csrf
                <h3 class="text-sm font-bold">Vincular mais reclamações</h3>
                @if($candidates->isNotEmpty())
                    <div class="mt-3 max-h-60 space-y-1.5 overflow-y-auto rounded-xl border border-line bg-white p-3">
                        @foreach($candidates as $c)
                            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="complaint_ids[]" value="{{ $c->id }}" class="checkbox mt-0.5"><span><span class="font-mono text-xs">{{ $c->protocol }}</span> · {{ $c->title }} <span class="text-xs text-muted">({{ $c->region }})</span></span></label>
                        @endforeach
                    </div>
                @endif
                <label for="protocols" class="label mt-3">Ou informe protocolos</label>
                <div class="flex gap-2"><input id="protocols" name="protocols" class="input font-mono" placeholder="01-12-26, 02-12-26"><button class="btn-primary shrink-0">Vincular</button></div>
                @error('complaint_ids')<p class="error">{{ $message }}</p>@enderror
            </form>
        </section>

        <section class="card p-6"><h2 class="font-bold">Histórico da demanda</h2><div class="mt-5"><x-timeline :items="$demand->histories->sortByDesc('id')->values()" show-author /></div></section>
    </div>

    <aside class="space-y-6">
        <section class="card p-5">
            <h2 class="font-bold">Alterar status</h2>
            <form method="POST" action="{{ route('admin.demands.status', $demand) }}" class="mt-3 space-y-3" data-loading>
                @csrf
                <select name="status" class="input" aria-label="Status">@foreach(\App\Enums\ComplaintStatus::options() as $v => $l)<option value="{{ $v }}" @selected($demand->status->value === $v)>{{ $l }}</option>@endforeach</select>
                <textarea name="note" rows="3" class="input" placeholder="Observação" aria-label="Observação" maxlength="2000"></textarea>
                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="cascade" value="0"><input type="checkbox" name="cascade" value="1" checked class="checkbox mt-0.5"> <span>Aplicar também às {{ $complaints->count() }} reclamações vinculadas (os moradores verão a atualização)</span></label>
                <button class="btn-primary w-full">Salvar status</button>
            </form>
        </section>
        @if($demand->responses->isNotEmpty())
            <section class="card p-5">
                <h2 class="font-bold">Respostas recebidas</h2>
                @foreach($demand->responses as $r)
                    <a href="{{ route('admin.responses.show', $r) }}" class="mt-3 flex items-center justify-between gap-2 text-sm hover:text-brand-700"><span>{{ $r->recipient->name }}</span><x-badge :tone="$r->classification->tone()">{{ $r->classification->label() }}</x-badge></a>
                @endforeach
            </section>
        @endif
        @if($demand->communityPosts->isNotEmpty())
            <section class="card p-5">
                <h2 class="font-bold">No mural</h2>
                @foreach($demand->communityPosts as $p)
                    <a href="{{ route('admin.community.edit', $p) }}" class="mt-3 block text-sm font-semibold hover:text-brand-700">{{ $p->title }} <span class="text-xs font-normal text-muted">{{ $p->is_published ? '· publicada' : '· rascunho' }}</span></a>
                @endforeach
            </section>
        @endif
    </aside>
</div>
@endsection

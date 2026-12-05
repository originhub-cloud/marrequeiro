@extends('layouts.admin', ['title' => $demand->exists ? 'Editar demanda' : 'Nova demanda coletiva'])


@section('content')
<x-admin.header :title="$demand->exists ? 'Editar '.$demand->code : 'Nova demanda coletiva'" :back="$demand->exists ? route('admin.demands.show', $demand) : route('admin.demands.index')" />

<form method="POST" action="{{ $demand->exists ? route('admin.demands.update', $demand) : route('admin.demands.store') }}" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    @if($demand->exists) @method('PUT') @endif
    <div class="card space-y-5 p-6 xl:col-span-2">
        <x-field name="title" label="Título" :value="$demand->title" required maxlength="160" placeholder="Ex.: Falta de iluminação na Rua das Flores" />
        <x-field name="description" label="Descrição" type="textarea" rows="5" :value="$demand->description" required hint="Descreva o problema coletivo de forma objetiva, sem dados pessoais." />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="complaint_category_id" label="Categoria" type="select" :options="$categories->pluck('name', 'id')" :value="$demand->complaint_category_id" required />
            <x-field name="region" label="Região (opcional)" :value="$demand->region" maxlength="120" />
            <x-field name="street" label="Rua" :value="$demand->street" maxlength="160" />
            <x-field name="reference_point" label="Ponto de referência" :value="$demand->reference_point" maxlength="255" />
            <x-field name="affected_residents" label="Moradores afetados (estimativa)" type="number" min="0" :value="$demand->affected_residents" required hint="Nunca menor que o número de reclamações vinculadas." />
            <x-field name="priority" label="Prioridade" type="select" :options="\App\Enums\Priority::options()" :value="$demand->priority?->value" required :placeholder="false" />
            @unless($demand->exists)
                <x-field name="status" label="Status inicial" type="select" :options="\App\Enums\ComplaintStatus::options()" :value="$demand->status?->value" required :placeholder="false" />
            @endunless
        </div>
    </div>
    <div class="space-y-6">
        @if($complaints->isNotEmpty())
            <div class="card p-5">
                <h2 class="font-bold">Reclamações a vincular ({{ $complaints->count() }})</h2>
                <ul class="mt-3 space-y-2">
                    @foreach($complaints as $c)
                        <li><label class="flex items-start gap-2 text-sm"><input type="checkbox" name="complaint_ids[]" value="{{ $c->id }}" checked class="checkbox mt-0.5"><span><span class="font-mono text-xs">{{ $c->protocol }}</span><span class="block font-semibold">{{ $c->title }}</span><span class="text-xs text-muted">{{ $c->street }} · {{ $c->region }}</span></span></label></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="card p-5">
            <button class="btn-primary w-full">{{ $demand->exists ? 'Salvar alterações' : 'Criar demanda coletiva' }}</button>
            <p class="mt-3 text-xs text-muted">Cada morador continua acompanhando o próprio protocolo. Um registro é adicionado ao histórico de cada reclamação vinculada.</p>
        </div>
    </div>
</form>
@endsection

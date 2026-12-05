@extends('layouts.admin', ['title' => 'Registrar resposta'])

@section('content')
<x-admin.header title="Registrar resposta" description="Registre o conteúdo integral da resposta. A publicação para os moradores é feita depois, com um resumo revisado." :back="route('admin.responses.index')" />

<form method="POST" action="{{ route('admin.responses.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    <div class="card space-y-5 p-6 xl:col-span-2">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="forwarding_batch_id" label="Encaminhamento" type="select" :options="$batches->mapWithKeys(fn ($b) => [$b->id => $b->number.' · '.$b->recipient->name])" :value="$batch?->id" placeholder="Nenhum (resposta avulsa)" />
            <x-field name="recipient_id" label="Destinatário que respondeu" type="select" :options="$recipients->pluck('name', 'id')" :value="$batch?->recipient_id" required />
            <x-field name="collective_demand_id" label="Demanda coletiva (opcional)" type="select" :options="$demands->mapWithKeys(fn ($d) => [$d->id => $d->code.' · '.\Illuminate\Support\Str::limit($d->title, 40)])" placeholder="Nenhuma" />
            <x-field name="complaint_protocol" label="Ou protocolo de reclamação" placeholder="01-12-26" maxlength="20" />
            <x-field name="received_at" label="Data da resposta" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
            <x-field name="classification" label="Classificação" type="select" :options="\App\Enums\ResponseClassification::options()" required />
        </div>
        <x-field name="content" label="Conteúdo da resposta" type="textarea" rows="8" required hint="Uso interno. Pode conter informações que não devem ser publicadas." />
        <div>
            <label for="documents" class="label">Anexos (ofícios e fotos, em PDF ou imagem)</label>
            <input id="documents" type="file" name="documents[]" multiple accept="application/pdf,image/jpeg,image/png,image/webp" class="input py-2">
            @error('documents.*')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="space-y-4">
        <div class="card p-5 text-sm text-muted">
            <p class="font-semibold text-ink">O que acontece ao registrar:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>O encaminhamento passa para “Respondido”.</li>
                <li>Se a resposta indicar andamento/atendimento, as reclamações passam para “Em resolução”.</li>
                <li>Nada é marcado como resolvido sem verificação da equipe.</li>
            </ul>
        </div>
        <button class="btn-primary w-full">Registrar resposta</button>
    </div>
</form>
@endsection

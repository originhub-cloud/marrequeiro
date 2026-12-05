@extends('layouts.admin', ['title' => 'Novo encaminhamento'])

@section('content')
<x-admin.header title="Novo encaminhamento" description="O encaminhamento começa em “Preparando”. Marque como enviado somente quando o envio realmente acontecer." :back="route('admin.forwardings.index')" />

@if($recipients->isEmpty())
    <x-empty-state icon="building" title="Cadastre um destinatário primeiro" description="É preciso ter ao menos um destinatário ativo.">
        <a href="{{ route('admin.recipients.create') }}" class="btn-primary">Cadastrar destinatário</a>
    </x-empty-state>
@else
<form method="POST" action="{{ route('admin.forwardings.store') }}" class="grid gap-6 xl:grid-cols-3" data-loading>
    @csrf
    <div class="card space-y-5 p-6 xl:col-span-2">
        <fieldset>
            <legend class="label">Destinatários <span class="text-red-600" aria-hidden="true">*</span></legend>
            <p class="hint -mt-1 mb-2">Marque um ou mais. Cada destinatário recebe o seu próprio encaminhamento, com envio, comprovante e resposta separados.</p>
            @error('recipient_ids')<p class="error">{{ $message }}</p>@enderror
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($recipients as $r)
                    <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-xl border border-line bg-white px-3 py-2 text-sm hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="checkbox" name="recipient_ids[]" value="{{ $r->id }}" class="checkbox" @checked(in_array($r->id, old('recipient_ids', [])))>
                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $r->name }}</span>@if($r->email)<span class="block truncate text-xs text-muted">{{ $r->email }}</span>@endif</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="channel" label="Meio de envio previsto" type="select" :options="\App\Enums\ForwardingChannel::options()" placeholder="A definir" />
        </div>
        <x-field name="subject" label="Assunto" required maxlength="255" placeholder="Ex.: Solicitação de reparo da iluminação pública na Rua X" />
        <x-field name="notes" label="Observações" type="textarea" rows="3" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="report_id" label="Relatório relacionado" type="select" :options="$reports->mapWithKeys(fn ($r) => [$r->id => $r->number.' · '.\Illuminate\Support\Str::limit($r->title, 40)])" placeholder="Nenhum" hint="As reclamações do relatório serão vinculadas." />
            <x-field name="response_due_on" label="Prazo esperado de resposta" type="date" min="{{ now()->toDateString() }}" />
        </div>

        {{-- Seleção de reclamações já registradas, pelo protocolo --}}
        <fieldset x-data="{ q: '', count: {{ count(old('complaint_ids', $preComplaints)) }} }" @change="count = $el.querySelectorAll('input[name=\'complaint_ids[]\']:checked').length">
            <legend class="label">Reclamações (protocolos)</legend>
            @error('complaint_ids')<p class="error">{{ $message }}</p>@enderror
            @if($complaints->isEmpty())
                <p class="text-sm text-muted">Nenhuma reclamação registrada.</p>
            @else
                <div class="flex flex-wrap items-center gap-3">
                    <input type="search" x-model="q" class="input max-w-xs" placeholder="Buscar por protocolo ou título" aria-label="Buscar reclamação">
                    <span class="text-sm text-muted"><strong class="text-ink" x-text="count">0</strong> selecionada(s)</span>
                </div>
                <div class="mt-3 max-h-96 divide-y divide-line overflow-y-auto rounded-xl border border-line">
                    @foreach($complaints as $c)
                        @php $search = mb_strtolower($c->protocol.' '.str_replace('-', '', $c->protocol).' '.$c->title); @endphp
                        <label class="flex cursor-pointer items-start gap-3 p-3 hover:bg-surface" x-show="!q || {{ json_encode($search) }}.includes(q.toLowerCase())">
                            <input type="checkbox" name="complaint_ids[]" value="{{ $c->id }}" class="checkbox mt-0.5" @checked(in_array($c->id, old('complaint_ids', $preComplaints)))>
                            <span class="min-w-0 flex-1">
                                <span class="font-mono text-xs font-bold text-brand-700">{{ $c->protocol }}</span>
                                <span class="block truncate text-sm font-semibold">{{ $c->title }}</span>
                                <span class="text-xs text-muted">{{ $c->category->name }} · {{ $c->created_at->format('d/m/Y') }}</span>
                            </span>
                            <x-status-badge :status="$c->status" />
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>
    </div>
    <div class="space-y-6">
        <fieldset class="card p-5">
            <legend class="sr-only">Demandas coletivas</legend>
            <h2 class="font-bold">Demandas coletivas</h2>
            @error('demand_ids')<p class="error">{{ $message }}</p>@enderror
            @if($demands->isEmpty())
                <p class="mt-2 text-sm text-muted">Nenhuma demanda coletiva em aberto.</p>
            @else
                <div class="mt-3 max-h-80 space-y-2 overflow-y-auto">
                    @foreach($demands as $d)
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="demand_ids[]" value="{{ $d->id }}" class="checkbox mt-0.5" @checked(in_array($d->id, old('demand_ids', [$preDemand])))><span><span class="font-mono text-xs">{{ $d->code }}</span> · {{ $d->title }} <span class="text-xs text-muted">({{ $d->complaints_count }} recl.)</span></span></label>
                    @endforeach
                </div>
            @endif
        </fieldset>
        <button class="btn-primary w-full">Criar encaminhamento</button>
    </div>
</form>
@endif
@endsection

@extends('layouts.admin', ['title' => 'Configurações'])

@section('content')
<x-admin.header title="Configurações" description="Contatos públicos, automações e política de retenção de dados." />

@php $days = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo']; @endphp
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6" data-loading>
    @csrf @method('PUT')
    @foreach($groups as $group => $title)
        @continue(! isset($settings[$group]))
        <section class="card space-y-5 p-6">
            <h2 class="text-lg font-bold">{{ $title }}</h2>
            @foreach($settings[$group] as $s)
                @if($s->type === 'boolean')
                    <div><x-field :name="$s->key" type="checkbox" :label="$s->label" :value="(bool) $s->value" />@if($s->help)<p class="hint ml-8">{{ $s->help }}</p>@endif</div>
                @elseif($s->key === 'weekly_report_day')
                    <x-field :name="$s->key" :label="$s->label" type="select" :options="$days" :value="$s->value" :placeholder="false" :hint="$s->help" />
                @elseif($s->key === 'weekly_report_time')
                    <x-field :name="$s->key" :label="$s->label" type="time" :value="$s->value" :hint="$s->help" />
                @elseif($s->type === 'integer')
                    <x-field :name="$s->key" :label="$s->label" type="number" :value="$s->value" :hint="$s->help" />
                @else
                    <x-field :name="$s->key" :label="$s->label" :type="str_contains($s->key, 'email') ? 'email' : (str_contains($s->key, 'url') ? 'url' : 'text')" :value="$s->value" :hint="$s->help" maxlength="255" />
                @endif
            @endforeach
        </section>
    @endforeach

    <section class="card p-6 text-sm">
        <h2 class="text-lg font-bold">Integrações externas</h2>
        <ul class="mt-3 space-y-2 text-muted">
            <li><span class="font-semibold text-ink">E-mail:</span> {{ config('voz.notifications.mail') ? 'notificações por e-mail habilitadas' : 'desativado' }} (variáveis <code>MAIL_*</code> e <code>VOZ_MAIL_NOTIFICATIONS</code> no arquivo .env).</li>
            <li><span class="font-semibold text-ink">WhatsApp:</span> não configurado. O sistema registra a preferência de contato, mas nenhuma mensagem é enviada por WhatsApp sem uma integração oficial configurada.</li>
            <li><span class="font-semibold text-ink">Envio de relatórios:</span> nunca automático. Os encaminhamentos são registrados manualmente após o envio real.</li>
        </ul>
    </section>

    <button class="btn-primary">Salvar configurações</button>
</form>
@endsection

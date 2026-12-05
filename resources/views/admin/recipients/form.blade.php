@extends('layouts.admin', ['title' => $recipient->exists ? 'Editar destinatário' : 'Novo destinatário'])

@section('content')
<x-admin.header :title="$recipient->exists ? 'Editar destinatário' : 'Novo destinatário'" :back="route('admin.recipients.index')" />

<form method="POST" action="{{ $recipient->exists ? route('admin.recipients.update', $recipient) : route('admin.recipients.store') }}" class="card max-w-2xl space-y-5 p-6" data-loading>
    @csrf
    @if($recipient->exists) @method('PUT') @endif
    <x-field name="name" label="Nome" :value="$recipient->name" required maxlength="255" placeholder="Ex.: Secretaria Municipal de Infraestrutura" />
    <x-field name="phone" label="WhatsApp" type="tel" :value="$recipient->phone" maxlength="30" inputmode="tel" placeholder="(77) 99999-9999" />
    <x-field name="email" label="E-mail" type="email" :value="$recipient->email" maxlength="255" placeholder="contato@exemplo.gov.br" />
    <button class="btn-primary w-full sm:w-auto">{{ $recipient->exists ? 'Salvar' : 'Cadastrar' }}</button>
</form>
@endsection

@extends('layouts.admin', ['title' => $message->subject])

@section('content')
<x-admin.header :title="$message->subject" :description="'Recebida em '.$message->created_at->format('d/m/Y H:i')" :back="route('admin.contact-messages.index')">
    <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn-primary"><x-icon name="mail" class="h-4 w-4" /> Responder por e-mail</a>
    <x-admin.delete-button :action="route('admin.contact-messages.destroy', $message)" :small="false" confirm="Excluir esta mensagem?" />
</x-admin.header>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="card p-6 xl:col-span-2"><p class="whitespace-pre-line text-[15px] leading-relaxed">{{ $message->message }}</p></section>
    <aside class="card h-fit p-6 text-sm">
        <h2 class="font-bold">Remetente</h2>
        <dl class="mt-3 space-y-2">
            <div><dt class="text-muted">Nome</dt><dd class="font-semibold">{{ $message->name }}</dd></div>
            <div><dt class="text-muted">E-mail</dt><dd class="break-all font-semibold">{{ $message->email }}</dd></div>
            @if($message->phone)<div><dt class="text-muted">Telefone</dt><dd class="font-semibold">{{ $message->phone }}</dd></div>@endif
        </dl>
        <p class="mt-4 text-xs text-muted">Use estes dados apenas para responder a esta mensagem.</p>
    </aside>
</div>
@endsection

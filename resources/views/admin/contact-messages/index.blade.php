@extends('layouts.admin', ['title' => 'Mensagens de contato'])

@section('content')
<x-admin.header title="Mensagens de contato" :description="$unread ? $unread.' mensagem(ns) não lida(s)' : 'Todas as mensagens foram lidas.'" />

<div class="mb-4 flex gap-2">
    <a href="{{ route('admin.contact-messages.index') }}" class="{{ $only !== 'nao-lidas' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Todas</a>
    <a href="{{ route('admin.contact-messages.index', ['filtro' => 'nao-lidas']) }}" class="{{ $only === 'nao-lidas' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Não lidas</a>
</div>

<div class="card overflow-hidden">
    @if($messages->isEmpty())
        <x-empty-state class="m-4 border-0" icon="mail" title="Nenhuma mensagem" />
    @else
        <ul class="divide-y divide-line">
            @foreach($messages as $m)
                <li>
                    <a href="{{ route('admin.contact-messages.show', $m) }}" class="flex items-start gap-3 px-5 py-4 hover:bg-surface">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $m->read_at ? 'bg-transparent' : 'bg-brand-600' }}" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="{{ $m->read_at ? 'font-medium' : 'font-bold' }}">{{ $m->subject }}</p>
                                <span class="text-xs text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-xs text-muted">{{ $m->name }} · {{ $m->email }}</p>
                            <p class="mt-1 line-clamp-1 text-sm text-muted">{{ $m->message }}</p>
                        </div>
                        @unless($m->read_at)<span class="sr-only">Não lida</span>@endunless
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="border-t border-line p-4">{{ $messages->links() }}</div>
    @endif
</div>
@endsection

@extends('layouts.public', ['title' => 'Notificações', 'noindex' => true])

@section('content')
<div class="container-page py-10">
    <div class="mx-auto max-w-3xl">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-2xl font-extrabold">Notificações</h1>
            @if(auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary btn-sm"><x-icon name="check" class="h-4 w-4" /> Marcar todas como lidas</button></form>
            @endif
        </div>
        @if($notifications->isEmpty())
            <x-empty-state class="mt-6" icon="bell" title="Nenhuma notificação" description="Você será avisado aqui sobre o andamento das suas reclamações." />
        @else
            <ul class="card mt-6 divide-y divide-line overflow-hidden">
                @foreach($notifications as $n)
                    <li>
                        <form method="POST" action="{{ route('notifications.open', $n->id) }}">
                            @csrf
                            <button class="flex w-full items-start gap-4 p-4 text-left transition hover:bg-surface {{ $n->read_at ? '' : 'bg-brand-50/50' }}">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $n->read_at ? 'bg-gray-100 text-muted' : 'bg-brand-100 text-brand-700' }}"><x-icon :name="$n->data['icon'] ?? 'bell'" class="h-5 w-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2 text-sm font-bold">{{ $n->data['title'] ?? 'Notificação' }} @unless($n->read_at)<span class="h-2 w-2 rounded-full bg-brand-500" aria-label="não lida"></span>@endunless</span>
                                    <span class="mt-0.5 block text-sm text-muted">{{ $n->data['message'] ?? '' }}</span>
                                    <span class="mt-1 block text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection

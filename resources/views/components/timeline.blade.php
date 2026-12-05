{{-- Histórico de movimentações. $items: coleção com from_status, to_status, note, created_at --}}
@props(['items', 'showAuthor' => false])
@if($items->isEmpty())
    <p class="text-sm text-muted">Nenhuma movimentação registrada.</p>
@else
    <ol class="relative space-y-6 border-l-2 border-brand-100 pl-6">
        @foreach($items as $item)
            <li class="relative">
                <span class="absolute -left-[33px] top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-white ring-2 ring-brand-500" aria-hidden="true">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                </span>
                <div class="flex flex-wrap items-center gap-2">
                    @if($item->to_status)<x-status-badge :status="$item->to_status" />@endif
                    @if($item->from_status && $item->from_status !== $item->to_status)
                        <span class="text-xs text-muted">antes: {{ $item->from_status->label() }}</span>
                    @endif
                    @if(isset($item->is_public) && ! $item->is_public)
                        <x-badge tone="gray" :dot="false"><x-icon name="lock" class="h-3 w-3" /> interno</x-badge>
                    @endif
                </div>
                <time class="mt-1 block text-xs text-muted" datetime="{{ $item->created_at->toIso8601String() }}">
                    {{ $item->created_at->format('d/m/Y \à\s H:i') }}
                    @if($showAuthor) · {{ $item->user?->name ?? 'Sistema' }}@endif
                </time>
                @if($item->note)<p class="mt-1.5 whitespace-pre-line text-sm text-ink">{{ $item->note }}</p>@endif
            </li>
        @endforeach
    </ol>
@endif

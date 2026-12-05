@props(['title', 'description' => null, 'back' => null])
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-brand-700"><x-icon name="arrow-left" class="h-4 w-4" /> Voltar</a>
        @endif
        <h1 class="text-2xl font-extrabold tracking-tight text-ink">{{ $title }}</h1>
        @if($description)<p class="mt-1 text-sm text-muted">{{ $description }}</p>@endif
    </div>
    @if(trim($slot))
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>

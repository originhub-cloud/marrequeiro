@props(['icon' => 'inbox', 'title' => 'Nada por aqui ainda', 'description' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-line bg-white px-6 py-12 text-center']) }}>
    <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>
    <h3 class="text-base font-bold text-ink">{{ $title }}</h3>
    @if($description)
        <p class="mt-1 max-w-md text-sm text-muted">{{ $description }}</p>
    @endif
    @if(trim($slot))
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>

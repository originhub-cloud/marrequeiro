@props(['label', 'value', 'icon' => 'chart', 'tone' => 'brand', 'hint' => null, 'href' => null])
@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'gold' => 'bg-gold-100 text-gold-700',
        'leaf' => 'bg-leaf-50 text-leaf-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'red' => 'bg-red-50 text-red-600',
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'gray' => 'bg-gray-100 text-gray-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
{{-- No celular o ícone fica acima do número, para caber em duas colunas --}}
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card flex flex-col items-start gap-3 p-4 sm:flex-row sm:gap-4 sm:p-5'.($href ? ' card-hover' : '')]) }}>
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:h-11 sm:w-11 {{ $tones[$tone] ?? $tones['brand'] }}">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="min-w-0">
        <span class="block font-display text-2xl font-extrabold tracking-tight text-ink">{{ is_numeric($value) ? \App\Support\Format::number($value) : $value }}</span>
        <span class="block text-[13px] font-medium leading-snug text-muted sm:text-sm">{{ $label }}</span>
        @if($hint)<span class="mt-0.5 block text-xs text-muted/80">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>

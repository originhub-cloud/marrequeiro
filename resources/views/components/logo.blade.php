@props(['light' => false, 'compact' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <img src="{{ asset('images/brasao.png') }}" alt="" width="40" height="48" class="h-11 w-auto shrink-0 drop-shadow-sm" decoding="async">
    @unless($compact)
        <span class="leading-none">
            <span class="block font-display text-[11px] font-semibold uppercase tracking-[.18em] {{ $light ? 'text-gold-300' : 'text-gold-600' }}">Voz do</span>
            <span class="block font-display text-lg font-extrabold {{ $light ? 'text-white' : 'text-brand-700' }}">Marrequeiro</span>
        </span>
    @endunless
</span>

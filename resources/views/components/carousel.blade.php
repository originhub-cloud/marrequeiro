@props(['label', 'count' => 0])
{{--
    Carrossel com rolagem nativa (scroll-snap): no celular o morador arrasta para o lado;
    no computador mostra 3 por vez com setas. Cada filho deve ter a classe "carousel-item".
--}}
<div {{ $attributes->merge(['class' => 'relative']) }}
     x-data="{
        index: 0, pages: 1, atStart: true, atEnd: {{ $count > 1 ? 'false' : 'true' }},
        measure() {
            const t = this.$refs.track, item = t.querySelector('.carousel-item');
            if (!item) return;
            const step = item.offsetWidth + parseFloat(getComputedStyle(t).columnGap || 0);
            const perView = Math.max(1, Math.round(t.clientWidth / step));
            this.pages = Math.max(1, {{ (int) $count }} - perView + 1);
            this.index = Math.min(this.pages - 1, Math.round(t.scrollLeft / step));
            this.atStart = t.scrollLeft <= 4;
            this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 4;
        },
        go(dir) {
            const t = this.$refs.track, item = t.querySelector('.carousel-item');
            const step = item.offsetWidth + parseFloat(getComputedStyle(t).columnGap || 0);
            t.scrollBy({ left: dir * step, behavior: 'smooth' });
        },
        to(i) {
            const t = this.$refs.track, item = t.querySelector('.carousel-item');
            const step = item.offsetWidth + parseFloat(getComputedStyle(t).columnGap || 0);
            t.scrollTo({ left: i * step, behavior: 'smooth' });
        },
     }"
     x-init="$nextTick(() => measure())" @resize.window.debounce.150ms="measure()"
     role="region" aria-roledescription="carrossel" aria-label="{{ $label }}">
    <div x-ref="track" @scroll.debounce.60ms="measure()"
         class="no-scrollbar -mx-4 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-px-4 px-4 -mt-3 pt-3 -mb-6 pb-8 sm:-mx-3 sm:scroll-px-3 sm:px-3"
         tabindex="0">
        {{ $slot }}
    </div>

    @if($count > 1)
        <div class="mt-4 flex items-center justify-center gap-3" x-show="pages > 1">
            <button type="button" @click="go(-1)" :disabled="atStart" class="hidden h-10 w-10 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition hover:bg-surface disabled:opacity-40 sm:flex" aria-label="Anteriores">
                <x-icon name="chevron-left" class="h-5 w-5" />
            </button>
            <div class="flex items-center gap-1.5" aria-hidden="true">
                <template x-for="i in pages" :key="i">
                    <button type="button" tabindex="-1" @click="to(i - 1)" class="h-2 rounded-full transition-all" :class="index === i - 1 ? 'w-6 bg-brand-600' : 'w-2 bg-brand-200'"></button>
                </template>
            </div>
            <button type="button" @click="go(1)" :disabled="atEnd" class="hidden h-10 w-10 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition hover:bg-surface disabled:opacity-40 sm:flex" aria-label="Próximos">
                <x-icon name="chevron-right" class="h-5 w-5" />
            </button>
        </div>
    @endif
</div>

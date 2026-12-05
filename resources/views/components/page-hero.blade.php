@props(['title', 'eyebrow' => null, 'description' => null, 'icon' => null])
{{-- Bandeira ao fundo (mesma imagem da página inicial), escurecida para a leitura; a altura vem só do texto --}}
<section class="relative overflow-hidden bg-brand-900 text-white">
    <picture aria-hidden="true">
        <source type="image/webp" srcset="{{ asset('images/bandeira-800.webp') }} 800w, {{ asset('images/bandeira.webp') }} 1600w" sizes="100vw">
        <img src="{{ asset('images/bandeira.jpg') }}" alt="" width="1600" height="900" decoding="async"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-50 saturate-[.85]">
    </picture>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-brand-900 via-brand-900/80 to-brand-900/30" aria-hidden="true"></div>
    <div class="container-page relative py-8 sm:py-14">
        @if($eyebrow)
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-gold-200 ring-1 ring-white/20">
                @if($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@endif {{ $eyebrow }}
            </span>
        @endif
        <h1 class="mt-3 max-w-3xl text-[26px] font-extrabold leading-tight drop-shadow sm:text-4xl">{{ $title }}</h1>
        @if($description)<p class="mt-2 max-w-2xl text-[15px] text-white/90 sm:mt-3 sm:text-lg">{{ $description }}</p>@endif
        @if(trim($slot))<div class="mt-5 sm:mt-6">{{ $slot }}</div>@endif
    </div>
    <x-flag-stripe />
</section>

@props(['complaint'])
{{-- Card público de reclamação: sem nome, contato ou protocolo de quem registrou --}}
@php
    $photo = $complaint->photoUrl();
    $post = $complaint->communityPosts->first();
    $category = $complaint->category;
@endphp
<article {{ $attributes->merge(['class' => 'card group flex flex-col overflow-hidden']) }} x-data="{ open: false }">
    <div class="relative aspect-[16/9] overflow-hidden bg-brand-50">
        @if($photo)
            <img src="{{ $photo }}" alt="Foto enviada na reclamação: {{ $complaint->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <span class="flex h-full w-full items-center justify-center" style="background: linear-gradient(135deg, {{ $category->color }}22, {{ $category->color }}0D)">
                <x-icon :name="$category->icon" class="h-12 w-12" style="color: {{ $category->color }}" />
            </span>
        @endif
        <span class="absolute left-3 top-3"><x-status-badge :status="$complaint->status" class="bg-white/95 shadow-sm" /></span>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-semibold uppercase tracking-wide" style="color: {{ $category->color }}">{{ $category->name }}</p>
        <h3 class="mt-1.5 text-lg font-bold leading-snug text-ink">{{ $complaint->title }}</h3>
        <p class="mt-2 whitespace-pre-line text-sm text-muted" :class="open ? '' : 'line-clamp-3'">{{ $complaint->description }}</p>
        @if(mb_strlen($complaint->description) > 140)
            <button type="button" class="mt-1 self-start text-sm font-semibold text-brand-700 hover:underline" @click="open = !open" :aria-expanded="open" x-text="open ? 'Ler menos' : 'Ler mais'">Ler mais</button>
        @endif
        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 pt-4 text-xs text-muted">
            <span class="flex items-center gap-1"><x-icon name="calendar" class="h-3.5 w-3.5" /> {{ $complaint->created_at->format('d/m/Y') }}</span>
            @if($post)
                <a href="{{ route('community.show', $post) }}" class="ml-auto flex items-center gap-1 font-semibold text-brand-700 hover:underline">Apoiar esta demanda <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
            @endif
        </div>
    </div>
</article>

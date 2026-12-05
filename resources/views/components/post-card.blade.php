@props(['post', 'supported' => false])
@php $cover = $post->coverUrl(); @endphp
<article {{ $attributes->merge(['class' => 'card card-hover group flex flex-col overflow-hidden']) }}>
    <a href="{{ route('community.show', $post) }}" class="relative block aspect-[16/9] overflow-hidden bg-brand-50" tabindex="-1" aria-hidden="true">
        @if($cover)
            <img src="{{ $cover }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <span class="flex h-full w-full items-center justify-center" style="background: linear-gradient(135deg, {{ $post->category->color }}22, {{ $post->category->color }}0D)">
                <x-icon :name="$post->category->icon" class="h-12 w-12" style="color: {{ $post->category->color }}" />
            </span>
        @endif
        <span class="absolute left-3 top-3"><x-status-badge :status="$post->status" class="bg-white/95 shadow-sm" /></span>
    </a>
    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-semibold uppercase tracking-wide" style="color: {{ $post->category->color }}">{{ $post->category->name }}</p>
        <h3 class="mt-1.5 text-lg font-bold leading-snug text-ink">
            <a href="{{ route('community.show', $post) }}" class="hover:text-brand-700 focus:outline-none">{{ $post->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $post->description }}</p>
        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 pt-4 text-xs text-muted">
            @if($post->region)<span class="flex items-center gap-1"><x-icon name="pin" class="h-3.5 w-3.5" /> {{ $post->region }}</span>@endif
            <span class="flex items-center gap-1"><x-icon name="calendar" class="h-3.5 w-3.5" /> {{ $post->published_at?->format('d/m/Y') }}</span>
            <span class="ml-auto flex items-center gap-1 font-semibold {{ $supported ? 'text-brand-600' : 'text-ink' }}"><x-icon name="hand" class="h-4 w-4" /> {{ $post->supports_count }} {{ $post->supports_count === 1 ? 'apoio' : 'apoios' }}</span>
        </div>
    </div>
</article>

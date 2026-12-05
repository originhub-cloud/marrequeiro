@props(['post'])
@php
    $before = $post->images->firstWhere('kind', 'before');
    $after = $post->images->firstWhere('kind', 'after');
    $cover = $post->coverUrl();
@endphp
<article {{ $attributes->merge(['class' => 'card card-hover flex flex-col overflow-hidden']) }}>
    @if($before && $after)
        <div class="grid grid-cols-2 gap-0.5 bg-line">
            <figure class="relative aspect-[4/3]"><img src="{{ $before->url() }}" alt="Antes: {{ $post->title }}" class="h-full w-full object-cover" loading="lazy"><figcaption class="absolute bottom-2 left-2 rounded-md bg-black/60 px-2 py-0.5 text-[11px] font-semibold text-white">Antes</figcaption></figure>
            <figure class="relative aspect-[4/3]"><img src="{{ $after->url() }}" alt="Depois: {{ $post->title }}" class="h-full w-full object-cover" loading="lazy"><figcaption class="absolute bottom-2 left-2 rounded-md bg-brand-600 px-2 py-0.5 text-[11px] font-semibold text-white">Depois</figcaption></figure>
        </div>
    @elseif($cover)
        <img src="{{ $cover }}" alt="" class="aspect-[16/9] w-full object-cover" loading="lazy">
    @endif
    <div class="flex flex-1 flex-col p-5">
        <x-badge tone="green"><x-icon name="check" class="h-3 w-3" /> Solução verificada</x-badge>
        <h3 class="mt-3 text-lg font-bold leading-snug"><a href="{{ route('community.show', $post) }}" class="hover:text-brand-700">{{ $post->title }}</a></h3>
        @if($post->solution_description)<p class="mt-2 line-clamp-3 text-sm text-muted">{{ $post->solution_description }}</p>@endif
        <dl class="mt-auto grid grid-cols-2 gap-2 pt-4 text-xs">
            @if($post->region)<div><dt class="text-muted">Local</dt><dd class="font-semibold">{{ $post->region }}</dd></div>@endif
            <div><dt class="text-muted">Solucionado em</dt><dd class="font-semibold">{{ $post->solved_on?->format('d/m/Y') ?? '-' }}</dd></div>
            @if($post->solvedBy)<div class="col-span-2"><dt class="text-muted">Responsável</dt><dd class="font-semibold">{{ $post->solvedBy->name }}</dd></div>@endif
        </dl>
    </div>
</article>

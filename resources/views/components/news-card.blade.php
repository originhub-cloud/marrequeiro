@props(['news'])
<article class="card card-hover group flex flex-col overflow-hidden">
    <a href="{{ route('news.show', $news) }}" class="block aspect-[16/9] overflow-hidden bg-brand-50" tabindex="-1" aria-hidden="true">
        @if($news->coverUrl())
            <img src="{{ $news->coverUrl() }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <span class="flex h-full items-center justify-center text-brand-300"><x-icon name="newspaper" class="h-12 w-12" /></span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <time class="text-xs font-semibold uppercase tracking-wide text-brand-600" datetime="{{ $news->published_at?->toDateString() }}">{{ $news->published_at?->translatedFormat('d \d\e F \d\e Y') }}</time>
        <h3 class="mt-2 text-lg font-bold leading-snug"><a href="{{ route('news.show', $news) }}" class="hover:text-brand-700">{{ $news->title }}</a></h3>
        <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $news->summary }}</p>
        <a href="{{ route('news.show', $news) }}" class="mt-auto pt-4 text-sm font-semibold text-brand-600 hover:text-brand-700">Ler mais <span aria-hidden="true">→</span><span class="sr-only"> sobre {{ $news->title }}</span></a>
    </div>
</article>

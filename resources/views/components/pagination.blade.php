@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginação" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-sm text-muted">
            Mostrando <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
            de <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-secondary btn-sm opacity-50" aria-disabled="true"><x-icon name="chevron-left" class="h-4 w-4" /><span class="sr-only">Anterior</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary btn-sm"><x-icon name="chevron-left" class="h-4 w-4" /><span class="sr-only">Anterior</span></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-sm text-muted">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="btn btn-sm bg-brand-500 text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn-secondary btn-sm hidden sm:inline-flex" aria-label="Página {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary btn-sm"><span class="sr-only">Próxima</span><x-icon name="chevron-right" class="h-4 w-4" /></a>
            @else
                <span class="btn-secondary btn-sm opacity-50" aria-disabled="true"><span class="sr-only">Próxima</span><x-icon name="chevron-right" class="h-4 w-4" /></span>
            @endif
        </div>
    </nav>
@endif

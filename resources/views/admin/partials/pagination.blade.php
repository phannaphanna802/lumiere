@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3" aria-label="Pagination">
        <p class="text-xs text-ink-soft">
            Showing <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
            of <span class="font-medium text-ink">{{ $paginator->total() }}</span>
        </p>
        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="a-page" aria-disabled="true" aria-label="Previous page"><x-icon name="chevron-left" size="14" /></span>
                @else
                    <a class="a-page" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-icon name="chevron-left" size="14" /></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="a-page border-transparent bg-transparent" aria-hidden="true">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="a-page" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="a-page" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="a-page" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-icon name="chevron-right" size="14" /></a>
                @else
                    <span class="a-page" aria-disabled="true" aria-label="Next page"><x-icon name="chevron-right" size="14" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif

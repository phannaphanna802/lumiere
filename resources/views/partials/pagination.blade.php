@if ($paginator->hasPages())
    <nav class="flex items-center justify-center gap-2" role="navigation" aria-label="{{ __('Page navigation') }}">
        @if ($paginator->onFirstPage())
            <span class="grid size-11 place-items-center rounded-full border border-line text-espresso-soft/40" aria-disabled="true"><x-icon name="chevron-left" :size="16" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-11 place-items-center rounded-full border border-line transition hover:border-espresso hover:bg-espresso hover:text-ivory" aria-label="{{ __('Previous page') }}"><x-icon name="chevron-left" :size="16" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-espresso-soft">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="grid size-11 place-items-center rounded-full bg-espresso text-sm text-ivory" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="grid size-11 place-items-center rounded-full border border-transparent text-sm transition hover:border-line" aria-label="{{ __('Page :number', ['number' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-11 place-items-center rounded-full border border-line transition hover:border-espresso hover:bg-espresso hover:text-ivory" aria-label="{{ __('Next page') }}"><x-icon name="chevron-right" :size="16" /></a>
        @else
            <span class="grid size-11 place-items-center rounded-full border border-line text-espresso-soft/40" aria-disabled="true"><x-icon name="chevron-right" :size="16" /></span>
        @endif
    </nav>
@endif

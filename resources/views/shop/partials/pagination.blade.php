@if ($paginator->hasPages())
    <nav class="catalog-pagination mt-8 flex justify-center gap-1" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="pagination-btn pagination-btn--disabled">←</span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                class="pagination-btn"
                hx-get="{{ $paginator->previousPageUrl() }}"
                hx-target="#product-grid"
                hx-swap="outerHTML swap:200ms settle:200ms"
                hx-push-url="true"
                hx-indicator="#catalog-loading"
            >←</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-ellipsis">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-btn pagination-btn--active" aria-current="page">{{ $page }}</span>
                    @else
                        <a
                            href="{{ $url }}"
                            class="pagination-btn"
                            hx-get="{{ $url }}"
                            hx-target="#product-grid"
                            hx-swap="outerHTML swap:200ms settle:200ms"
                            hx-push-url="true"
                            hx-indicator="#catalog-loading"
                        >{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                class="pagination-btn"
                hx-get="{{ $paginator->nextPageUrl() }}"
                hx-target="#product-grid"
                hx-swap="outerHTML swap:200ms settle:200ms"
                hx-push-url="true"
                hx-indicator="#catalog-loading"
            >→</a>
        @else
            <span class="pagination-btn pagination-btn--disabled">→</span>
        @endif
    </nav>
@endif

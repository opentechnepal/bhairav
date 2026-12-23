@if ($paginator->hasPages())
    <nav class="catalog-pagination mt-8 flex flex-wrap justify-center gap-1.5" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="pagination-btn pagination-btn--disabled inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm store-border-subtle store-text-muted opacity-50 cursor-not-allowed" aria-disabled="true" aria-label="Previous page">←</span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                class="pagination-btn inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-medium transition-colors store-border-subtle bg-[var(--shop-surface)] store-text hover:border-[var(--shop-primary)] hover:text-[var(--shop-primary)]"
                aria-label="Previous page"
                hx-get="{{ $paginator->previousPageUrl() }}"
                hx-target="#shop-catalog"
                hx-swap="outerHTML swap:200ms settle:200ms"
                hx-push-url="true"
                hx-indicator="#catalog-loading"
            >←</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-ellipsis inline-flex h-10 items-center px-2 text-sm store-text-muted">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-btn pagination-btn--active inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-semibold border-[var(--shop-primary)] bg-[var(--shop-primary)] text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a
                            href="{{ $url }}"
                            class="pagination-btn inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-medium transition-colors store-border-subtle bg-[var(--shop-surface)] store-text hover:border-[var(--shop-primary)] hover:text-[var(--shop-primary)]"
                            aria-label="Page {{ $page }}"
                            hx-get="{{ $url }}"
                            hx-target="#shop-catalog"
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
                class="pagination-btn inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-medium transition-colors store-border-subtle bg-[var(--shop-surface)] store-text hover:border-[var(--shop-primary)] hover:text-[var(--shop-primary)]"
                aria-label="Next page"
                hx-get="{{ $paginator->nextPageUrl() }}"
                hx-target="#shop-catalog"
                hx-swap="outerHTML swap:200ms settle:200ms"
                hx-push-url="true"
                hx-indicator="#catalog-loading"
            >→</a>
        @else
            <span class="pagination-btn pagination-btn--disabled inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm store-border-subtle store-text-muted opacity-50 cursor-not-allowed" aria-disabled="true" aria-label="Next page">→</span>
        @endif
    </nav>
@endif

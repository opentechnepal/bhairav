@php
    $catalogTitle = !empty($search)
        ? 'Results for “'.$search.'”'
        : ($activeCategory?->name ?? 'All products');
@endphp

<div id="shop-catalog"
     data-total="{{ $products->total() }}"
     data-title="{{ $catalogTitle }}"
     data-active-filters="{{ $activeFilterCount }}"
     data-in-stock="{{ request()->boolean('in_stock') ? '1' : '0' }}"
     data-on-sale="{{ request()->boolean('on_sale') ? '1' : '0' }}">
    @if($activeFilterCount > 0)
        <div id="active-filters" class="mb-6 flex flex-wrap items-center gap-2">
            <span class="text-sm store-text-muted">Active:</span>

            @if(!empty($search))
                <a href="{{ route('products.index', $queryParams(['q' => null])) }}" class="filter-chip">
                    Search: {{ Str::limit($search, 24) }}
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if($activeCategory)
                <a href="{{ route('products.index', $queryParams(['category' => null])) }}" class="filter-chip">
                    {{ $activeCategory->name }}
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if(request('tag'))
                <a href="{{ route('products.index', $queryParams(['tag' => null])) }}" class="filter-chip">
                    Tag: {{ $tags->firstWhere('slug', request('tag'))?->name ?? request('tag') }}
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if(request()->filled('min_price') || request()->filled('max_price'))
                <a href="{{ route('products.index', $queryParams(['min_price' => null, 'max_price' => null])) }}" class="filter-chip">
                    Price: @npr(request('min_price', $priceBounds?->min_price ?? 0)) – @npr(request('max_price', $priceBounds?->max_price ?? 0))
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if(request()->boolean('in_stock'))
                <a href="{{ route('products.index', $queryParams(['in_stock' => null])) }}" class="filter-chip">
                    In stock
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if(request()->boolean('on_sale'))
                @php $clearSaleUrl = route('products.index', $queryParams(['on_sale' => null])); @endphp
                <a
                    href="{{ $clearSaleUrl }}"
                    class="filter-chip"
                    hx-get="{{ $clearSaleUrl }}"
                    hx-target="#shop-catalog"
                    hx-swap="outerHTML swap:200ms settle:200ms"
                    hx-push-url="true"
                    hx-indicator="#catalog-loading"
                >
                    On sale
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            @if($sort !== 'newest')
                <a href="{{ route('products.index', $queryParams(['sort' => null])) }}" class="filter-chip">
                    {{ $sortLabels[$sort] ?? $sort }}
                    <span aria-hidden="true">×</span>
                </a>
            @endif

            <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline ml-1">
                Clear all
            </a>
        </div>
    @else
        <div id="active-filters" class="mb-6 hidden" aria-hidden="true"></div>
    @endif

    <div id="catalog-results">
        @if(!empty($search) && ($searchMode ?? 'none') === 'fuzzy')
            <p class="mb-4 text-sm store-text-secondary">
                Showing similar results for “{{ $search }}”.
            </p>
        @endif

        @include('shop.partials.product-grid', ['products' => $products])
    </div>
</div>

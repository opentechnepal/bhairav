@props([
    'formId' => 'shop-filters',
    'categories',
    'tags',
    'priceBounds',
    'activeCategory' => null,
    'variant' => 'sidebar',
])

@php
    $minBound = (int) floor($priceBounds->min_price ?? 0);
    $maxBound = (int) ceil($priceBounds->max_price ?? 10000);
    $currentMin = request()->filled('min_price') ? (int) request('min_price') : $minBound;
    $currentMax = request()->filled('max_price') ? (int) request('max_price') : $maxBound;
    $priceStep = max(1, (int) round(($maxBound - $minBound) / 200));
    $isDrawer = $variant === 'drawer';
    $linkClass = $isDrawer ? 'filter-link filter-link-touch' : 'filter-link';

    $queryParams = fn (array $overrides = []) => array_filter(array_merge(
        request()->only('q', 'category', 'sort', 'tag', 'min_price', 'max_price', 'in_stock', 'on_sale'),
        $overrides,
    ), fn ($value) => $value !== null && $value !== '' && $value !== false);
@endphp

<form
    id="{{ $formId }}"
    action="{{ route('products.index') }}"
    method="GET"
    hx-get="{{ route('products.index') }}"
    hx-target="#shop-catalog"
    hx-swap="outerHTML swap:200ms settle:200ms"
    hx-push-url="true"
    hx-indicator="#catalog-loading"
    class="space-y-0"
>
    @foreach(request()->only('q', 'category', 'sort', 'tag', 'in_stock', 'on_sale') as $key => $value)
        @if($value !== null && $value !== '' && $value !== false)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="filter-section filter-section-first">
        <p class="filter-label">Categories</p>
        <ul @class([
            'mt-2.5 space-y-0.5 pr-1',
            'max-h-56 overflow-y-auto' => ! $isDrawer,
        ])>
            <li>
                @php $allProductsUrl = route('products.index', $queryParams(['category' => null])); @endphp
                <a
                    href="{{ $allProductsUrl }}"
                    class="{{ $linkClass }} {{ !request('category') ? 'filter-link-active' : '' }}"
                    data-filter-category=""
                    data-filter-category-label="All products"
                    hx-get="{{ $allProductsUrl }}"
                    hx-target="#shop-catalog"
                    hx-swap="outerHTML swap:200ms settle:200ms"
                    hx-push-url="true"
                    hx-indicator="#catalog-loading"
                >
                    <span>All products</span>
                </a>
            </li>
            @foreach($categories as $category)
                @php $categoryUrl = route('products.index', $queryParams(['category' => $category->slug])); @endphp
                <li>
                    <a
                        href="{{ $categoryUrl }}"
                        class="{{ $linkClass }} {{ request('category') === $category->slug ? 'filter-link-active' : '' }}"
                        data-filter-category="{{ $category->slug }}"
                        data-filter-category-label="{{ $category->name }}"
                        hx-get="{{ $categoryUrl }}"
                        hx-target="#shop-catalog"
                        hx-swap="outerHTML swap:200ms settle:200ms"
                        hx-push-url="true"
                        hx-indicator="#catalog-loading"
                    >
                        <span>{{ $category->name }}</span>
                        @if(isset($category->products_count))
                            <span class="filter-count">{{ $category->products_count }}</span>
                        @endif
                    </a>
                </li>
                @foreach($category->children as $child)
                    @php $childUrl = route('products.index', $queryParams(['category' => $child->slug])); @endphp
                    <li>
                        <a
                            href="{{ $childUrl }}"
                            class="{{ $linkClass }} filter-link-nested {{ request('category') === $child->slug ? 'filter-link-active' : '' }}"
                            data-filter-category="{{ $child->slug }}"
                            data-filter-category-label="{{ $child->name }}"
                            hx-get="{{ $childUrl }}"
                            hx-target="#shop-catalog"
                            hx-swap="outerHTML swap:200ms settle:200ms"
                            hx-push-url="true"
                            hx-indicator="#catalog-loading"
                        >
                            <span>{{ $child->name }}</span>
                            @if(isset($child->products_count))
                                <span class="filter-count">{{ $child->products_count }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>

    @if($tags->isNotEmpty())
        <div class="filter-section">
            <p class="filter-label">Tags</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($tags as $tag)
                    @php
                        $tagActive = request('tag') === $tag->slug;
                        $tagUrl = route('products.index', $queryParams(['tag' => $tagActive ? null : $tag->slug]));
                    @endphp
                    <a
                        href="{{ $tagUrl }}"
                        class="filter-pill {{ $tagActive ? 'filter-pill-active' : '' }}"
                        data-filter-tag="{{ $tag->slug }}"
                        hx-get="{{ $tagUrl }}"
                        hx-target="#shop-catalog"
                        hx-swap="outerHTML swap:200ms settle:200ms"
                        hx-push-url="true"
                        hx-indicator="#catalog-loading"
                    >
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div
        class="filter-section"
        data-price-range-root
        data-min-bound="{{ $minBound }}"
        data-max-bound="{{ $maxBound }}"
        data-step="{{ $priceStep }}"
        data-current-min="{{ $currentMin }}"
        data-current-max="{{ $currentMax }}"
    >
        <p class="filter-label">Price</p>

        @if($minBound < $maxBound)
            <div class="price-filter">
                <p class="price-filter-value" data-price-range-display>
                    @npr($currentMin) – @npr($currentMax)@if($currentMax >= $maxBound)+@endif
                </p>

                <div class="price-filter-rail" data-price-rail>
                    <div class="price-filter-track" aria-hidden="true"></div>
                    <div class="price-filter-fill" data-price-range-fill aria-hidden="true"></div>
                    <button
                        type="button"
                        class="price-filter-handle"
                        data-price-handle-min
                        role="slider"
                        aria-label="Minimum price"
                    ></button>
                    <button
                        type="button"
                        class="price-filter-handle"
                        data-price-handle-max
                        role="slider"
                        aria-label="Maximum price"
                    ></button>
                </div>

                <div class="price-filter-limits" aria-hidden="true">
                    <span>@npr($minBound)</span>
                    <span>@npr($maxBound)+</span>
                </div>
            </div>
        @endif

        <input
            type="hidden"
            name="min_price"
            data-price-min-input
            value="{{ request()->filled('min_price') ? $currentMin : '' }}"
        >
        <input
            type="hidden"
            name="max_price"
            data-price-max-input
            value="{{ request()->filled('max_price') ? $currentMax : '' }}"
        >

        <button
            type="button"
            class="price-filter-reset"
            data-price-reset
            @class(['hidden' => ! request()->filled('min_price') && ! request()->filled('max_price')])
        >
            Clear price filter
        </button>
    </div>
</form>

<div class="filter-section filter-section-last space-y-2.5">
    @php
        $inStockActive = request()->boolean('in_stock');
        $onSaleActive = request()->boolean('on_sale');
    @endphp
    <button
        type="button"
        class="filter-stock-toggle {{ $inStockActive ? 'filter-stock-toggle-active' : '' }}"
        data-filter-stock-toggle
        aria-checked="{{ $inStockActive ? 'true' : 'false' }}"
        role="checkbox"
    >
        <span class="filter-stock-toggle-box" aria-hidden="true">
            @if($inStockActive)
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            @endif
        </span>
        <span>In stock only</span>
    </button>

    <button
        type="button"
        class="filter-stock-toggle {{ $onSaleActive ? 'filter-stock-toggle-active' : '' }}"
        data-filter-sale-toggle
        aria-checked="{{ $onSaleActive ? 'true' : 'false' }}"
        role="checkbox"
    >
        <span class="filter-stock-toggle-box" aria-hidden="true">
            @if($onSaleActive)
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            @endif
        </span>
        <span>On sale</span>
    </button>
</div>

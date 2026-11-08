@props([
    'categories',
    'onSale' => false,
    'idPrefix' => 'filter',
])

@php
    $queryParams = fn (array $overrides = []) => array_filter(array_merge(
        request()->only('q', 'category', 'sort', 'on_sale'),
        $overrides,
    ), fn ($value) => $value !== null && $value !== '');
@endphp

<div {{ $attributes->merge(['class' => 'space-y-0']) }}>
    <div class="filter-section filter-section-first">
        <p class="filter-label">Categories</p>
        <ul class="mt-2.5 space-y-0.5">
            <li>
                <a href="{{ route('products.index', $queryParams(['category' => null])) }}"
                   class="filter-link {{ !request('category') ? 'filter-link-active' : '' }}">
                    <span>All products</span>
                    <span class="filter-count">{{ $categories->sum('products_count') }}</span>
                </a>
            </li>
            @foreach($categories as $cat)
                <li>
                    <a href="{{ route('products.index', $queryParams(['category' => $cat->slug])) }}"
                       class="filter-link {{ request('category') === $cat->slug ? 'filter-link-active' : '' }}">
                        <span>{{ $cat->name }}</span>
                        <span class="filter-count">{{ $cat->products_count }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="filter-section filter-section-last">
        <a href="{{ route('products.index', $queryParams(['on_sale' => $onSale ? null : '1'])) }}"
           class="filter-offers-toggle {{ $onSale ? 'filter-offers-toggle-active' : '' }}">
            <span class="filter-offers-toggle-icon" aria-hidden="true">%</span>
            <span>Special offers</span>
        </a>
    </div>
</div>

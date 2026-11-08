@extends('store.layout')

@section('title', 'Products - '.$shop->name)

@section('content')
@php
    $pageTitle = !empty($search)
        ? 'Results for “'.$search.'”'
        : (($onSale ?? false) ? 'Special offers' : ($activeCategory?->name ?? 'All products'));

    $queryParams = fn (array $overrides = []) => array_filter(array_merge(
        request()->only('q', 'category', 'sort', 'on_sale'),
        $overrides,
    ), fn ($value) => $value !== null && $value !== '');
@endphp

<div x-data="{ filtersOpen: false, variantModalOpen: false, selectedVariants: {}, quantity: 1 }" @keydown.escape.window="filtersOpen = false; variantModalOpen = false; $dispatch('variant:selected', {attribute: '', value: ''})">
    {{-- Mobile filter drawer --}}
    <div
        x-show="filtersOpen"
        x-cloak
        class="fixed inset-0 z-50 lg:hidden"
        aria-modal="true"
        role="dialog"
    >
        <div
            x-show="filtersOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="absolute inset-0 bg-gray-900/50"
            @click="filtersOpen = false"
        ></div>

        <div
            x-show="filtersOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="absolute inset-y-0 left-0 w-full max-w-sm bg-white shadow-xl flex flex-col"
        >
            <div class="flex items-center justify-between px-4 py-4 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900">Browse</h2>
                <button type="button" @click="filtersOpen = false" class="p-2 rounded-lg text-gray-500 hover:bg-gray-100" aria-label="Close filters">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-4">
                <x-products.filter-panel
                    :categories="$categories"
                    :on-sale="$onSale"
                    id-prefix="drawer"
                />
            </div>
            <div class="p-4 border-t border-gray-100 bg-gray-50">
                <button type="button" @click="filtersOpen = false" class="w-full btn-primary py-2.5 rounded-lg font-medium">
                    Show {{ $products->total() }} {{ Str::plural('result', $products->total()) }}
                </button>
            </div>
        </div>
    </div>

    <div class="mb-6">
        <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-shop-primary transition">Home</a>
            <span class="mx-2 text-gray-300">/</span>
            <span class="text-gray-800">Shop</span>
        </nav>

        <div class="catalog-search-hero card p-4 sm:p-6 mb-6">
            <form action="{{ route('products.index') }}" method="GET" class="relative">
                @foreach(request()->only('category', 'sort', 'on_sale') as $key => $value)
                    @if($value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="catalog-search" class="sr-only">Search products</label>
                <x-search-field
                    id="catalog-search"
                    :value="$search"
                    placeholder="Search by name, category, or SKU…"
                    size="large"
                    :suggest-url="route('products.suggest')"
                    suggest-target="catalog-search-suggest"
                />
            </form>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="section-title">{{ $pageTitle }}</h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                    @if($products->hasPages())
                        · page {{ $products->currentPage() }} of {{ $products->lastPage() }}
                    @endif
                </p>
            </div>

            <div class="catalog-toolbar flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="filtersOpen = true"
                    class="filter-toolbar-btn lg:hidden"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M3 12h10M3 20h6"/></svg>
                    Categories
                    @if($activeFilterCount > 0)
                        <span class="filter-badge">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <form method="GET" class="flex items-center gap-2 flex-1 sm:flex-none">
                    @foreach(request()->only('q', 'category', 'on_sale') as $key => $value)
                        @if($value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="sort-toolbar" class="text-sm text-gray-600 shrink-0">Sort</label>
                    <select name="sort" id="sort-toolbar" onchange="this.form.submit()" class="filter-select min-w-[160px]">
                        @foreach($sortLabels as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>

                <a href="{{ route('products.index', $queryParams(['on_sale' => $onSale ? null : '1'])) }}"
                   class="filter-pill {{ $onSale ? 'filter-pill-active' : '' }}">
                    On sale
                </a>
            </div>
        </div>

        @if(!empty($search) && ($searchMode ?? 'none') === 'fuzzy')
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Showing similar results for “{{ $search }}”.
                @if($didYouMean)
                    Did you mean <span class="font-semibold">{{ $didYouMean }}</span>?
                @endif
                Check spelling or browse categories below.
            </div>
        @endif

        @if($activeFilterCount > 0)
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="text-sm text-gray-500">Filters:</span>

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

                @if($onSale)
                    <a href="{{ route('products.index', $queryParams(['on_sale' => null])) }}" class="filter-chip">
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

                <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">
                    Clear all
                </a>
            </div>
        @endif
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <aside class="hidden lg:block lg:w-60 xl:w-64 shrink-0">
            <div class="filter-panel filter-panel-soft sticky top-24">
                <div class="filter-panel-body">
                    <p class="text-sm font-semibold text-gray-900 mb-4">Browse</p>
                    <x-products.filter-panel
                        :categories="$categories"
                        :on-sale="$onSale"
                        id-prefix="desktop"
                    />
                </div>
            </div>
        </aside>

        <div class="flex-1 min-w-0">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 lg:gap-7">
                @forelse($products as $product)
                    <x-product-card :product="$product" />
                @empty
                    <div class="col-span-full card p-10 sm:p-14 text-center">
                        <div class="mx-auto w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl mb-4">🔍</div>
                        <h2 class="text-lg font-semibold text-gray-900">No products found</h2>
                        <p class="mt-2 text-gray-500 max-w-md mx-auto">
                            @if($activeFilterCount > 0)
                                Try a different spelling, fewer filters, or browse a category.
                            @else
                                Check back soon — new items are added regularly.
                            @endif
                        </p>
                        @if($categories->isNotEmpty() && $activeFilterCount > 0)
                            <div class="mt-6 flex flex-wrap justify-center gap-2">
                                @foreach($categories->take(4) as $cat)
                                    <a href="{{ route('products.index', ['category' => $cat->slug]) }}" class="filter-pill">
                                        {{ $cat->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        <div class="mt-6 flex flex-wrap justify-center gap-3">
                            @if($activeFilterCount > 0)
                                <a href="{{ route('products.index') }}" class="btn-primary px-5 py-2 rounded-lg text-sm font-medium">
                                    Clear filters
                                </a>
                            @endif
                            <a href="{{ route('home') }}" class="px-5 py-2 rounded-lg text-sm font-medium border border-gray-300 hover:border-[var(--shop-primary)] hover:text-shop-primary">
                                Back to home
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if($products->hasPages())
                <div class="mt-10">{{ $products->links() }}</div>
            @endif
        </div>
    </div>

    <div class="hidden">
        <div x-data="{ variantSelection: {}, quantity: 1 }" @variant:selected.window="
            $event.detail.attribute && $event.detail.value && (
                variantSelection[$event.detail.attribute] = $event.detail.value,
                $dispatch('cart:updated', {
                    variant: {
                        id: '{{ $product->variants->first()->id ?? '' }}',
                        name: '{{ $product->name }}',
                        price: {{ $product->min_price }},
                        quantity: quantity
                    }
                })
            )"
        >
        </div>
    </div>
@endsection
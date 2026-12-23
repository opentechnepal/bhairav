@extends('store.layout')

@section('title', ($activeCategory?->name ?? 'Shop').' - '.$shop->name)

@section('content')
@php
    $pageTitle = !empty($search)
        ? 'Results for “'.$search.'”'
        : ($activeCategory?->name ?? 'All products');
@endphp

<div>
    <nav class="text-sm store-text-muted mb-4" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-shop-primary transition">Home</a>
        <span class="mx-2 store-text-muted">/</span>
        <span class="store-text">Shop</span>
    </nav>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <div class="min-w-0">
            <h1 id="catalog-page-title" class="section-title">{{ $pageTitle }}</h1>
            <p class="text-sm store-text-muted mt-1">
                <span id="catalog-result-count">{{ $products->total() }}</span>
                <span id="catalog-result-label">{{ Str::plural('product', $products->total()) }}</span>
                @if($products->hasPages())
                    · page {{ $products->currentPage() }} of {{ $products->lastPage() }}
                @endif
            </p>
        </div>

        <div class="catalog-toolbar-actions w-full sm:w-auto">
            <button
                type="button"
                class="filter-toolbar-btn flex-1 sm:flex-none lg:hidden"
                data-shop-open-filters
                aria-haspopup="dialog"
                aria-controls="shop-filter-drawer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M3 12h10M3 20h6"/></svg>
                Filters
                <span id="catalog-filter-badge" @class(['filter-badge', 'hidden' => $activeFilterCount === 0])>{{ $activeFilterCount }}</span>
            </button>

            <form
                action="{{ route('products.index') }}"
                method="GET"
                hx-get="{{ route('products.index') }}"
                hx-target="#shop-catalog"
                hx-swap="outerHTML swap:200ms settle:200ms"
                hx-push-url="true"
                hx-indicator="#catalog-loading"
                hx-trigger="change from:#shop-sort"
                class="catalog-sort-form flex-1 sm:flex-none"
            >
                @foreach(request()->only('q', 'category', 'tag', 'min_price', 'max_price', 'in_stock', 'on_sale') as $key => $value)
                    @if($value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="shop-sort" class="sr-only">Sort products</label>
                <select
                    name="sort"
                    id="shop-sort"
                    class="catalog-sort-select filter-select min-w-0 sm:min-w-[11rem]"
                >
                    @foreach($sortLabels as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <aside class="hidden lg:block lg:w-60 xl:w-64 shrink-0">
            <div class="filter-panel filter-panel-soft sticky top-24">
                <div class="filter-panel-accent" aria-hidden="true"></div>
                <div class="filter-panel-body">
                    <div class="filter-panel-head">
                        <p class="filter-panel-title">Refine</p>
                        <p class="filter-panel-sub">Narrow by category, price, and availability</p>
                    </div>
                    @include('shop.partials.filters-panel', [
                        'formId' => 'shop-filters-desktop',
                        'categories' => $categories,
                        'tags' => $tags,
                        'priceBounds' => $priceBounds,
                        'activeCategory' => $activeCategory,
                        'variant' => 'sidebar',
                    ])
                </div>
            </div>
        </aside>

        <div class="flex-1 min-w-0">
            <div id="catalog-loading" class="htmx-indicator items-center gap-2 text-sm store-text-muted mb-4" aria-live="polite">
                <svg class="h-4 w-4 animate-spin text-shop-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Updating results…
            </div>

            @include('shop.partials.catalog-body', compact(
                'products', 'tags', 'priceBounds', 'activeCategory', 'search', 'searchMode', 'sort', 'sortLabels', 'activeFilterCount', 'queryParams'
            ))
        </div>
    </div>
</div>

@push('overlays')
<div
    id="shop-filter-drawer"
    class="shop-filter-drawer lg:hidden hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Product filters"
    aria-hidden="true"
>
    <div class="shop-filter-drawer-backdrop" data-shop-close-filters tabindex="-1"></div>

    <div class="shop-filter-drawer-panel">
        <div class="shop-filter-drawer-header">
            <div>
                <h2 class="text-lg font-semibold store-text">Filters</h2>
                @if($activeFilterCount > 0)
                    <p id="catalog-drawer-active-count" class="text-xs store-text-muted mt-0.5">{{ $activeFilterCount }} active</p>
                @else
                    <p id="catalog-drawer-active-count" class="text-xs store-text-muted mt-0.5 hidden" aria-hidden="true"></p>
                @endif
            </div>
            <button
                type="button"
                class="shop-filter-drawer-close"
                data-shop-close-filters
                aria-label="Close filters"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="shop-filter-drawer-body">
            @include('shop.partials.filters-panel', [
                'formId' => 'shop-filters-mobile',
                'categories' => $categories,
                'tags' => $tags,
                'priceBounds' => $priceBounds,
                'activeCategory' => $activeCategory,
                'variant' => 'drawer',
            ])
        </div>

        <div class="shop-filter-drawer-footer">
            @if($activeFilterCount > 0)
                <a href="{{ route('products.index', request()->only('q') ? ['q' => request('q')] : []) }}" class="btn-secondary w-full py-2.5 rounded-[10px] font-medium text-center mb-2" data-shop-close-filters>
                    Clear filters
                </a>
            @endif
            <button type="button" data-shop-close-filters class="w-full btn-primary py-3 rounded-[10px] font-medium min-h-11">
                Show <span data-catalog-total>{{ $products->total() }}</span> <span data-catalog-total-label>{{ Str::plural('product', $products->total()) }}</span>
            </button>
        </div>
    </div>
</div>
@endpush

@push('head')
<style>
    .htmx-indicator { display: none; }
    .htmx-request .htmx-indicator,
    .htmx-request.htmx-indicator { display: flex; }
    .htmx-request#shop-catalog { opacity: 0.55; transition: opacity 0.15s ease; }
</style>
@endpush

@push('scripts')
<script>
    function setShopFiltersOpen(open) {
        const drawer = document.getElementById('shop-filter-drawer');
        if (!drawer) return;

        drawer.classList.toggle('hidden', !open);
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('overflow-hidden', open);
        document.documentElement.classList.toggle('overflow-hidden', open);
    }

    document.querySelector('[data-shop-open-filters]')?.addEventListener('click', () => setShopFiltersOpen(true));

    document.getElementById('shop-filter-drawer')?.addEventListener('click', (event) => {
        if (event.target.closest('[data-shop-close-filters]')) {
            setShopFiltersOpen(false);
            return;
        }

        if (event.target.closest('[data-filter-category], [data-filter-tag], [data-filter-stock-toggle], [data-filter-sale-toggle]')) {
            setShopFiltersOpen(false);
        }
    });

    window.addEventListener('shop:open-filters', () => setShopFiltersOpen(true));
    window.addEventListener('shop:close-filters', () => setShopFiltersOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setShopFiltersOpen(false);
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            setShopFiltersOpen(false);
        }
    });

    function pluralProducts(count) {
        return Number(count) === 1 ? 'product' : 'products';
    }

    const productsIndexUrl = @json(route('products.index'));

    function buildProductsFilterUrl(overrides = {}) {
        const params = new URLSearchParams(window.location.search);

        Object.entries(overrides).forEach(([key, value]) => {
            if (value === null || value === '' || value === false) {
                params.delete(key);
            } else {
                params.set(key, String(value));
            }
        });

        const query = params.toString();

        return query ? `${productsIndexUrl}?${query}` : productsIndexUrl;
    }

    function getStockFilterState(catalogEl) {
        const catalog = catalogEl || document.getElementById('shop-catalog');

        if (catalog?.dataset.inStock !== undefined) {
            return catalog.dataset.inStock === '1';
        }

        return new URL(window.location.href).searchParams.get('in_stock') === '1';
    }

    function getSaleFilterState(catalogEl) {
        const catalog = catalogEl || document.getElementById('shop-catalog');

        if (catalog?.dataset.onSale !== undefined) {
            return catalog.dataset.onSale === '1';
        }

        return new URL(window.location.href).searchParams.get('on_sale') === '1';
    }

    function catalogTitleFromParams(params) {
        const search = params.get('q');

        if (search) {
            return `Results for “${search}”`;
        }

        const category = params.get('category') || '';
        const link = document.querySelector(`[data-filter-category="${category}"]`);

        return link?.dataset.filterCategoryLabel || 'All products';
    }

    function syncShopFilterHighlights(catalogEl, params = null) {
        const searchParams = params || new URL(window.location.href).searchParams;
        const category = searchParams.get('category') || '';
        const tag = searchParams.get('tag') || '';
        const inStock = params ? searchParams.get('in_stock') === '1' : getStockFilterState(catalogEl);
        const onSale = params ? searchParams.get('on_sale') === '1' : getSaleFilterState(catalogEl);

        document.querySelectorAll('[data-filter-category]').forEach((link) => {
            link.classList.toggle('filter-link-active', link.dataset.filterCategory === category);
        });

        document.querySelectorAll('[data-filter-tag]').forEach((link) => {
            const active = link.dataset.filterTag === tag;
            link.classList.toggle('filter-pill-active', active);
        });

        setStockToggleState(inStock);
        setSaleToggleState(onSale);
    }

    function syncCatalogChromeFromParams(params, { updateTitle = true } = {}) {
        if (updateTitle) {
            const titleEl = document.getElementById('catalog-page-title');

            if (titleEl) {
                titleEl.textContent = catalogTitleFromParams(params);
            }
        }

        syncShopFilterHighlights(null, params);
    }

    function isCatalogHtmxElement(elt) {
        if (! elt) {
            return false;
        }

        const target = elt.getAttribute('hx-target')
            || elt.closest('[hx-target]')?.getAttribute('hx-target');

        return target === '#shop-catalog';
    }

    function paramsFromHtmxRequest(event) {
        const requestPath = event.detail.pathInfo?.requestPath;

        if (! requestPath) {
            return null;
        }

        return new URL(requestPath, window.location.origin).searchParams;
    }

    const stockToggleCheckIcon = '<svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';

    function setStockToggleState(active) {
        document.querySelectorAll('[data-filter-stock-toggle]').forEach((toggle) => {
            toggle.classList.toggle('filter-stock-toggle-active', active);
            toggle.setAttribute('aria-checked', active ? 'true' : 'false');

            const box = toggle.querySelector('.filter-stock-toggle-box');

            if (box) {
                box.innerHTML = active ? stockToggleCheckIcon : '';
            }
        });

        syncStockFilterForms(active);
    }

    function syncFilterFormParam(paramName, active) {
        ['shop-filters-desktop', 'shop-filters-mobile'].forEach((formId) => {
            const form = document.getElementById(formId);

            if (! form) {
                return;
            }

            const existing = form.querySelector(`input[name="${paramName}"]`);

            if (active) {
                if (existing) {
                    existing.value = '1';
                } else {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = paramName;
                    input.value = '1';
                    form.appendChild(input);
                }
            } else {
                existing?.remove();
            }
        });
    }

    function syncStockFilterForms(inStock) {
        syncFilterFormParam('in_stock', inStock);
    }

    function setSaleToggleState(active) {
        document.querySelectorAll('[data-filter-sale-toggle]').forEach((toggle) => {
            toggle.classList.toggle('filter-stock-toggle-active', active);
            toggle.setAttribute('aria-checked', active ? 'true' : 'false');

            const box = toggle.querySelector('.filter-stock-toggle-box');

            if (box) {
                box.innerHTML = active ? stockToggleCheckIcon : '';
            }
        });

        syncSaleFilterForms(active);
    }

    function syncSaleFilterForms(onSale) {
        syncFilterFormParam('on_sale', onSale);
    }

    function isStockFilterActive() {
        return getStockFilterState();
    }

    function isSaleFilterActive() {
        return getSaleFilterState();
    }

    function syncShopCatalogMeta(catalog) {
        if (!catalog) return;

        const total = catalog.dataset.total ?? '0';
        const title = catalog.dataset.title ?? 'All products';
        const activeFilters = Number(catalog.dataset.activeFilters ?? 0);

        const titleEl = document.getElementById('catalog-page-title');
        if (titleEl) titleEl.textContent = title;

        const countEl = document.getElementById('catalog-result-count');
        if (countEl) countEl.textContent = total;

        const labelEl = document.getElementById('catalog-result-label');
        if (labelEl) labelEl.textContent = pluralProducts(total);

        document.querySelectorAll('[data-catalog-total]').forEach((el) => {
            el.textContent = total;
        });

        document.querySelectorAll('[data-catalog-total-label]').forEach((el) => {
            el.textContent = pluralProducts(total);
        });

        const badge = document.getElementById('catalog-filter-badge');
        if (badge) {
            badge.textContent = activeFilters;
            badge.classList.toggle('hidden', activeFilters === 0);
        }

        const drawerCount = document.getElementById('catalog-drawer-active-count');
        if (drawerCount) {
            if (activeFilters > 0) {
                drawerCount.textContent = `${activeFilters} active`;
                drawerCount.classList.remove('hidden');
                drawerCount.removeAttribute('aria-hidden');
            } else {
                drawerCount.textContent = '';
                drawerCount.classList.add('hidden');
                drawerCount.setAttribute('aria-hidden', 'true');
            }
        }
    }

    // in-stock checkbox: HTMX caches hx-get at init so toggling the URL in JS does NOTHING. whole ajax handler = 2hr muge.
    document.body.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-filter-stock-toggle]');

        if (! toggle) {
            return;
        }

        event.preventDefault();

        const turningOn = ! isStockFilterActive();
        const url = buildProductsFilterUrl({ in_stock: turningOn ? '1' : null });

        document.querySelectorAll('[data-filter-stock-toggle]').forEach((btn) => {
            btn.setAttribute('aria-busy', 'true');
        });

        if (! window.htmx) {
            window.location.href = url;

            return;
        }

        window.htmx.ajax('GET', url, {
            target: '#shop-catalog',
            swap: 'outerHTML swap:200ms settle:200ms',
            push: true,
            indicator: '#catalog-loading',
        }).finally(() => {
            document.querySelectorAll('[data-filter-stock-toggle]').forEach((btn) => {
                btn.removeAttribute('aria-busy');
            });
        });
    });

    document.body.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-filter-sale-toggle]');

        if (! toggle) {
            return;
        }

        event.preventDefault();

        const turningOn = ! isSaleFilterActive();
        const url = buildProductsFilterUrl({ on_sale: turningOn ? '1' : null });

        document.querySelectorAll('[data-filter-sale-toggle]').forEach((btn) => {
            btn.setAttribute('aria-busy', 'true');
        });

        if (! window.htmx) {
            window.location.href = url;

            return;
        }

        window.htmx.ajax('GET', url, {
            target: '#shop-catalog',
            swap: 'outerHTML swap:200ms settle:200ms',
            push: true,
            indicator: '#catalog-loading',
        }).finally(() => {
            document.querySelectorAll('[data-filter-sale-toggle]').forEach((btn) => {
                btn.removeAttribute('aria-busy');
            });
        });
    });

    document.body.addEventListener('click', (event) => {
        const link = event.target.closest('[data-filter-category]');

        if (! link?.dataset.filterCategoryLabel) {
            return;
        }

        const titleEl = document.getElementById('catalog-page-title');

        if (titleEl) {
            titleEl.textContent = link.dataset.filterCategoryLabel;
        }

        const category = link.dataset.filterCategory || '';

        document.querySelectorAll('[data-filter-category]').forEach((item) => {
            item.classList.toggle('filter-link-active', item.dataset.filterCategory === category);
        });
    });

    document.body.addEventListener('htmx:beforeRequest', (event) => {
        if (! isCatalogHtmxElement(event.detail.elt)) {
            return;
        }

        const params = paramsFromHtmxRequest(event);

        if (params) {
            syncCatalogChromeFromParams(params);
        }
    });

    document.body.addEventListener('htmx:afterSwap', (event) => {
        if (event.detail.target?.id !== 'shop-catalog') return;

        syncShopCatalogMeta(event.detail.target);
        syncShopFilterHighlights(event.detail.target, new URL(window.location.href).searchParams);
        window.dispatchEvent(new CustomEvent('shop:close-filters'));
    });

    window.addEventListener('popstate', () => {
        syncCatalogChromeFromParams(new URL(window.location.href).searchParams);
    });

    syncShopFilterHighlights();
</script>
@endpush
@endsection

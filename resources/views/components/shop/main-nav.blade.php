{{-- Primary store navigation: pet categories with subcategory dropdowns. --}}
@php
    $carePages = \Illuminate\Support\Facades\Schema::hasTable('shop_pages')
        ? \App\Models\ShopPage::query()
            ->where('shop_id', $shop->id)
            ->where('is_published', true)
            ->whereIn('slug', ['about', 'delivery-returns', 'contact'])
            ->orderBy('sort_order')
            ->get(['slug', 'title'])
        : collect();
@endphp

<nav aria-label="Store" class="store-main-nav border-t store-border-subtle">
    {{-- Desktop --}}
    <div class="hidden lg:flex items-center gap-1 pt-3 text-sm">
        @foreach($navCategories as $category)
            <div class="relative group">
                <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                   class="flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium store-text transition hover:text-shop-primary"
                   aria-haspopup="true">
                    {{ $category->name }}
                    @if($category->children->isNotEmpty())
                        <svg class="h-3.5 w-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    @endif
                </a>

                @if($category->children->isNotEmpty())
                    <div class="invisible absolute left-0 top-full z-50 w-72 translate-y-1 rounded-xl border p-2 opacity-0 shadow-lg transition duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100"
                         style="background-color: var(--shop-surface); border-color: var(--shop-border);">
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                           class="block rounded-lg px-3 py-2 text-xs font-semibold uppercase tracking-[0.12em] store-text-muted transition hover:text-shop-primary">
                            All {{ $category->name }}
                        </a>
                        <div class="my-1 border-t store-border-subtle"></div>
                        @foreach($category->children as $child)
                            <a href="{{ route('products.index', ['category' => $child->slug]) }}"
                               class="block rounded-lg px-3 py-2 store-text transition store-hover-surface hover:text-shop-primary">
                                {{ $child->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        <span class="mx-2 h-5 w-px" style="background-color: var(--shop-border)"></span>

        <a href="{{ route('products.index', ['on_sale' => 1]) }}"
           class="rounded-lg px-3 py-2 font-medium text-shop-primary transition hover:underline">
            Special offers
        </a>
        <a href="{{ route('products.index', ['sort' => 'newest']) }}"
           class="rounded-lg px-3 py-2 font-medium store-text transition hover:text-shop-primary">
            New arrivals
        </a>

        @foreach($carePages as $page)
            <a href="{{ route('pages.show', $page->slug) }}"
               class="rounded-lg px-3 py-2 font-medium store-text transition hover:text-shop-primary">
                {{ $page->title }}
            </a>
        @endforeach
    </div>

    {{-- Mobile / tablet --}}
    <div class="lg:hidden pt-3">
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold store-text store-hover-surface [&::-webkit-details-marker]:hidden">
                Browse the store
                <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
            </summary>
            <div class="mt-2 space-y-1 pb-2">
                @foreach($navCategories as $category)
                    <details class="rounded-lg border store-border-subtle">
                        <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2 text-sm font-medium store-text [&::-webkit-details-marker]:hidden">
                            {{ $category->name }}
                            <svg class="h-3.5 w-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-3 pb-2">
                            <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                               class="block py-1.5 text-sm text-shop-primary">All {{ $category->name }}</a>
                            @foreach($category->children as $child)
                                <a href="{{ route('products.index', ['category' => $child->slug]) }}"
                                   class="block py-1.5 text-sm store-text-muted">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach

                <a href="{{ route('products.index', ['on_sale' => 1]) }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium text-shop-primary">Special offers</a>
                <a href="{{ route('products.index', ['sort' => 'newest']) }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium store-text">New arrivals</a>
                @foreach($carePages as $page)
                    <a href="{{ route('pages.show', $page->slug) }}"
                       class="block rounded-lg px-3 py-2 text-sm font-medium store-text">{{ $page->title }}</a>
                @endforeach
            </div>
        </details>
    </div>
</nav>

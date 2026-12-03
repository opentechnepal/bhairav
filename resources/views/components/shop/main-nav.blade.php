{{-- Primary store navigation: pet categories with subcategory dropdowns, offers, support links. --}}
@php
    $petIcon = fn ($category): string => match (true) {
        str_contains(strtolower($category->name), 'dog') => 'dog',
        str_contains(strtolower($category->name), 'cat') => 'cat',
        str_contains(strtolower($category->name), 'bird'), str_contains(strtolower($category->name), 'small') => 'bird',
        str_contains(strtolower($category->name), 'fish'), str_contains(strtolower($category->name), 'aquarium') => 'fish',
        default => 'paw',
    };

    $carePages = \Illuminate\Support\Facades\Schema::hasTable('shop_pages')
        ? \App\Models\ShopPage::query()
            ->where('shop_id', $shop->id)
            ->where('is_published', true)
            ->whereIn('slug', ['about', 'delivery-returns', 'contact'])
            ->orderBy('sort_order')
            ->get(['slug', 'title'])
        : collect();

    $currentCategory = request('category');
    $categoryActive = fn ($category): bool => $currentCategory === $category->slug
        || $category->children->contains('slug', $currentCategory);
    $pageActive = fn ($page): bool => request()->routeIs('pages.show')
        && request()->route('slug') === $page->slug;
@endphp

<nav aria-label="{{ __('Store') }}" class="store-main-nav border-t store-border-subtle">
    {{-- Desktop --}}
    <div class="hidden items-center justify-between gap-4 pt-2 lg:flex">
        <div class="flex min-w-0 items-center gap-0.5">
            <a href="{{ route('products.index') }}"
               class="nav-link {{ request()->routeIs('products.index') && ! $currentCategory && ! request('on_sale') && request('sort') !== 'newest' ? 'is-active' : '' }}"
               @if(request()->routeIs('products.index') && ! $currentCategory && ! request('on_sale') && request('sort') !== 'newest') aria-current="page" @endif>
                {{ __('Shop all') }}
            </a>

            @foreach($navCategories as $category)
                <div class="group relative">
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="nav-link {{ $categoryActive($category) ? 'is-active' : '' }}"
                       @if($categoryActive($category)) aria-current="page" @endif
                       @if($category->children->isNotEmpty()) aria-haspopup="true" @endif>
                        <span class="nav-pet fun-pet fun-pet-{{ $petIcon($category) }}" aria-hidden="true"></span>
                        {{ $category->name }}
                        @if($category->children->isNotEmpty())
                            <svg class="nav-chevron h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        @endif
                    </a>

                    @if($category->children->isNotEmpty())
                        <div class="nav-dropdown invisible absolute left-0 top-full z-50 w-[24rem] translate-y-1 rounded-xl border p-2 opacity-0 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100"
                             style="background-color: var(--shop-surface); border-color: var(--shop-border);">
                            <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                               class="nav-dropdown-all">
                                {{ __('All :category', ['category' => $category->name]) }}
                                <span aria-hidden="true">→</span>
                            </a>
                            <div class="mt-1 grid grid-cols-2 gap-0.5">
                                @foreach($category->children as $child)
                                    <a href="{{ route('products.index', ['category' => $child->slug]) }}"
                                       class="nav-dropdown-link {{ $currentCategory === $child->slug ? 'is-active' : '' }}">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            <span class="mx-1.5 h-5 w-px shrink-0" style="background-color: var(--shop-border)" aria-hidden="true"></span>

            <a href="{{ route('products.index', ['on_sale' => 1]) }}"
               class="nav-link nav-link--sale {{ request('on_sale') ? 'is-active' : '' }}"
               @if(request('on_sale')) aria-current="page" @endif>
                <span class="nav-sale-dot" aria-hidden="true"></span>
                {{ __('Special offers') }}
            </a>
            <a href="{{ route('products.index', ['sort' => 'newest']) }}"
               class="nav-link {{ request('sort') === 'newest' && request()->routeIs('products.index') ? 'is-active' : '' }}">
                {{ __('New arrivals') }}
            </a>
        </div>

        <div class="hidden shrink-0 items-center gap-0.5 xl:flex">
            @foreach($carePages as $page)
                <a href="{{ route('pages.show', $page->slug) }}"
                   class="nav-link nav-link--utility {{ $pageActive($page) ? 'is-active' : '' }}"
                   @if($pageActive($page)) aria-current="page" @endif>
                    {{ $page->title }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Mobile / tablet --}}
    <div class="pt-2 lg:hidden">
        <details class="store-mobile-menu group">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-sm font-semibold store-text store-hover-surface [&::-webkit-details-marker]:hidden"
                     style="border-color: var(--shop-border)">
                <span class="flex items-center gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>
                    </svg>
                    {{ __('Browse the store') }}
                </span>
                <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
            </summary>

            <div class="mt-2 rounded-xl border p-2" style="background-color: var(--shop-surface); border-color: var(--shop-border)">
                <p class="mobile-nav-label">{{ __('Shop by pet') }}</p>
                <div class="space-y-1">
                    @foreach($navCategories as $category)
                        <details class="rounded-lg border store-border-subtle {{ $categoryActive($category) ? 'is-active-category' : '' }}">
                            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-sm font-medium store-text [&::-webkit-details-marker]:hidden">
                                <span class="flex items-center gap-2">
                                    <span class="nav-pet fun-pet fun-pet-{{ $petIcon($category) }}" aria-hidden="true"></span>
                                    {{ $category->name }}
                                </span>
                                <svg class="h-3.5 w-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                </svg>
                            </summary>
                            <div class="grid grid-cols-2 gap-1 px-3 pb-3">
                                <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                                   class="mobile-nav-child font-semibold text-shop-primary">
                                    {{ __('All :category', ['category' => $category->name]) }}
                                </a>
                                @foreach($category->children as $child)
                                    <a href="{{ route('products.index', ['category' => $child->slug]) }}"
                                       class="mobile-nav-child {{ $currentCategory === $child->slug ? 'is-active' : '' }}">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>

                <p class="mobile-nav-label mt-3">{{ __('Discover') }}</p>
                <div class="space-y-0.5">
                    <a href="{{ route('products.index') }}" class="mobile-nav-link">{{ __('All products') }}</a>
                    <a href="{{ route('products.index', ['on_sale' => 1]) }}" class="mobile-nav-link text-shop-primary">{{ __('Special offers') }}</a>
                    <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="mobile-nav-link">{{ __('New arrivals') }}</a>
                </div>

                @if($carePages->isNotEmpty())
                    <p class="mobile-nav-label mt-3">{{ __('Help') }}</p>
                    <div class="space-y-0.5">
                        @foreach($carePages as $page)
                            <a href="{{ route('pages.show', $page->slug) }}" class="mobile-nav-link">{{ $page->title }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </details>
    </div>
</nav>

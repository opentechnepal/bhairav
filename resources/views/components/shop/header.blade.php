<header class="store-header">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="py-4 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 group">
                @php($brandWords = preg_split('/\s+/', trim((string) $shop->name), 2) ?: [$shop->name])
                <img
                    src="{{ $shop->logoUrl() ?? asset('images/bhairav-mark.svg') }}"
                    alt="{{ $shop->name }}"
                    class="h-11 w-11 object-contain"
                    width="44"
                    height="44"
                >
                <div class="leading-none">
                    <span class="block text-xl font-semibold uppercase tracking-[0.02em] store-text group-hover:text-shop-primary transition" style="font-family: var(--shop-font-display)">{{ $brandWords[0] }}</span>
                    @if(! empty($brandWords[1]))
                        <span class="block mt-1 text-[10px] uppercase tracking-[0.3em] store-text-muted">{{ $brandWords[1] }}</span>
                    @elseif($shop->tagline)
                        <span class="hidden sm:block mt-1 text-[10px] uppercase tracking-[0.2em] store-text-muted max-w-[200px] truncate">{{ $shop->tagline }}</span>
                    @endif
                </div>
            </a>

            @unless(request()->routeIs('products.index'))
                <form action="{{ route('products.index') }}" method="GET" class="hidden md:block flex-1 max-w-md mx-4">
                    <x-search-field
                        :value="request('q')"
                        placeholder="Search products…"
                        :suggest-url="route('products.suggest')"
                        suggest-target="header-search-suggest"
                    />
                </form>
            @endunless

            <nav class="flex items-center gap-2 sm:gap-3 text-sm font-medium shrink-0">
                <x-shop.theme-toggle />
                @if($shop->checkoutEnabled())
                    @php($cartCount = app(\App\Services\CartService::class)->getItemCount())
                    <button
                        type="button"
                        id="cart-toggle"
                        class="relative inline-flex items-center gap-1.5 h-10 px-3 rounded-[10px] store-hover-surface transition"
                        aria-label="Open cart"
                        hx-get="{{ route('cart.drawer') }}"
                        hx-target="#cart-sidebar"
                        hx-swap="innerHTML"
                    >
                        <svg class="w-5 h-5 store-text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/></svg>
                        <span
                            id="cart-badge"
                            class="cart-badge"
                            data-poll-visible
                            hx-get="{{ route('cart.badge') }}"
                            hx-trigger="every 60s"
                            hx-swap="innerHTML"
                        >@include('store.cart.badge', ['count' => $cartCount])</span>
                    </button>
                @endif
                @auth
                    <x-shop.account-menu />
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline store-text-muted hover:text-shop-primary px-2">Login</a>
                    <a href="{{ route('register') }}" class="btn-primary h-10 px-4 rounded-[10px] text-sm">Join</a>
                @endauth
            </nav>
        </div>

        @unless(request()->routeIs('products.index'))
            <form action="{{ route('products.index') }}" method="GET" class="md:hidden pb-3">
                <x-search-field
                    :value="request('q')"
                    placeholder="Search products…"
                    :suggest-url="route('products.suggest')"
                    suggest-target="header-search-suggest-mobile"
                />
            </form>
        @endunless

        @if(isset($navCategories) && $navCategories->isNotEmpty() && ! request()->routeIs('products.index', 'home'))
            <nav class="header-cat-nav hidden lg:flex gap-2 pb-3 overflow-x-auto text-sm border-t store-border-subtle pt-3 scrollbar-hide">
                <a href="{{ route('products.index', request()->only('q', 'sort', 'on_sale')) }}"
                   class="filter-pill {{ !request('category') && request()->routeIs('products.index') ? 'filter-pill-active' : '' }}">
                    All
                </a>
                @foreach($navCategories as $category)
                    <a href="{{ route('products.index', array_merge(request()->only('q', 'sort', 'on_sale'), ['category' => $category->slug])) }}"
                       class="filter-pill {{ request('category') === $category->slug ? 'filter-pill-active' : '' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        @endif
    </div>
</header>

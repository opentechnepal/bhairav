<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="scroll-smooth"
      style="@foreach(($settings ?? \App\Services\SettingService::forShop($shop))->cssVariables() as $var => $val){{ $var }}:{{ $val }};@endforeach">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($seo) ? $seo->title : trim($__env->yieldContent('title', $settings->name() ?? $shop->name)) }}</title>
    @isset($seo)
        <x-seo :data="$seo" />
    @endisset
    @stack('head')
    @if(($settings ?? null)?->faviconUrl() ?? $shop->faviconUrl())
        <link rel="icon" href="{{ ($settings ?? null)?->faviconUrl() ?? $shop->faviconUrl() }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: 'var(--color-primary)',
                        accent: 'var(--color-accent)',
                    },
                    fontFamily: {
                        sans: ['"DM Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        display: ['"DM Serif Display"', 'ui-serif', 'Georgia', 'serif'],
                    },
                    animation: {
                        'fade-in-up': 'fade-in-up 300ms ease-out forwards',
                    },
                    keyframes: {
                        'fade-in-up': {
                            '0%': { opacity: '0', transform: 'translateY(16px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                    },
                },
            },
        };
    </script>

    <script src="https://unpkg.com/htmx.org@2.0.4"></script>

    <style type="text/tailwindcss">
        @layer base {
            body {
                @apply font-sans text-stone-900 antialiased bg-stone-50;
            }
            h1, h2, h3, h4 {
                @apply font-display;
            }
        }
        @layer utilities {
            .scrollbar-hide {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
            .scrollbar-hide::-webkit-scrollbar {
                display: none;
            }
        }
        @layer components {
            .btn-primary {
                @apply inline-flex items-center justify-center font-medium transition-all duration-200
                    bg-[var(--color-primary)] text-white shadow-sm
                    hover:brightness-105 hover:shadow-md
                    active:translate-y-px
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2
                    disabled:opacity-50 disabled:pointer-events-none;
            }
            .btn-secondary {
                @apply inline-flex items-center justify-center font-medium transition-all duration-200
                    bg-white text-stone-800 border border-stone-200 shadow-sm
                    hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]
                    active:translate-y-px
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2
                    disabled:opacity-50 disabled:pointer-events-none;
            }
            .btn-ghost {
                @apply inline-flex items-center justify-center font-medium transition-all duration-200
                    text-stone-700 bg-transparent
                    hover:bg-stone-100 hover:text-stone-900
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 focus-visible:ring-offset-2
                    disabled:opacity-50 disabled:pointer-events-none;
            }
            .btn-danger {
                @apply inline-flex items-center justify-center font-medium transition-all duration-200
                    bg-red-600 text-white shadow-sm
                    hover:bg-red-700
                    active:translate-y-px
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2
                    disabled:opacity-50 disabled:pointer-events-none;
            }
            .field-input {
                @apply w-full rounded-lg border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-sm
                    placeholder:text-stone-400
                    focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/20
                    disabled:bg-stone-50 disabled:text-stone-500;
            }
            .field-label {
                @apply block text-sm font-medium text-stone-700 mb-1.5;
            }
            .icon-btn {
                @apply inline-flex items-center justify-center rounded-full p-2 text-stone-600 transition-colors
                    hover:bg-stone-100 hover:text-stone-900
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2;
            }
            .nav-link {
                @apply text-sm font-medium text-stone-600 transition-colors hover:text-stone-900
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2 rounded-md px-1;
            }
            .skeleton-shimmer {
                @apply relative overflow-hidden bg-stone-200;
            }
            .skeleton-shimmer::after {
                content: '';
                @apply absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/60 to-transparent;
                animation: shimmer 1.4s infinite;
            }
            @keyframes shimmer {
                100% { transform: translateX(100%); }
            }
            /* Legacy storefront pages — migrate to components over time */
            .card {
                @apply rounded-2xl border border-stone-100 bg-white shadow-sm;
            }
            .section-title {
                @apply font-display text-2xl font-normal tracking-tight text-stone-900 md:text-3xl;
            }
            .filter-pill {
                @apply shrink-0 rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition;
            }
            .filter-pill:hover {
                @apply border-[var(--color-primary)] text-[var(--color-primary)];
            }
            .filter-pill-active {
                @apply border-[var(--color-primary)] text-[var(--color-primary)];
                background-color: color-mix(in srgb, var(--color-primary) 8%, white);
            }
            .text-shop-primary { color: var(--color-primary); }
            .bg-shop-primary { background-color: var(--color-primary); }
            .input-field { @apply field-input mt-1; }
            .catalog-search-hero {
                @apply border-0 shadow-md;
                background: linear-gradient(135deg, color-mix(in srgb, var(--color-primary) 6%, white), color-mix(in srgb, var(--color-accent) 10%, white));
            }
            .search-field { @apply relative w-full; }
            .search-field-input {
                @apply field-input pr-11;
            }
            .search-field-btn {
                @apply absolute right-1.5 top-1/2 -translate-y-1/2 flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--color-primary)] text-white;
            }
            .search-suggest-panel {
                @apply absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-2xl border border-stone-100 bg-white shadow-xl;
            }
            .search-suggest-panel:empty { @apply hidden; }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">
    <div id="page-progress" class="fixed top-0 left-0 right-0 z-[60] h-0.5 bg-[var(--color-accent)] origin-left scale-x-0 transition-transform duration-300" aria-hidden="true"></div>

    <div id="nav-sentinel" class="h-px w-full" aria-hidden="true"></div>

    <header id="site-header" class="sticky top-0 z-50 border-b border-transparent bg-stone-50/90 backdrop-blur-md transition-shadow duration-300">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4 lg:h-[4.5rem]">
                <div class="flex items-center gap-6 lg:gap-10">
                    <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2 rounded-lg">
                        {{-- LOGO_PLACEHOLDER: ~180×50px horizontal logo slot. Upload via Filament shop branding when designer assets arrive. --}}
                        @if($settings->logoUrl())
                            <img src="{{ $settings->logoUrl() }}" alt="{{ $settings->name() }}" class="h-[50px] w-auto max-w-[180px] object-contain">
                        @else
                            <span class="flex h-[50px] w-[180px] items-center justify-center rounded-md border border-dashed border-stone-300 bg-stone-100/80 px-3 text-center font-display text-sm tracking-tight text-stone-600 transition-colors group-hover:border-[var(--color-primary)] group-hover:text-[var(--color-primary)]" role="img" aria-label="{{ $settings->name() }} logo placeholder">
                                {{ $settings->name() }}
                            </span>
                        @endif
                    </a>

                    <nav class="hidden items-center gap-6 lg:flex" aria-label="Primary">
                        <a href="{{ route('products.index') }}" class="nav-link">Shop</a>
                        @if(isset($navCategories) && $navCategories->isNotEmpty())
                            <div class="relative group">
                                <button type="button" class="nav-link inline-flex items-center gap-1" aria-haspopup="true" aria-expanded="false">
                                    Categories
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div class="invisible absolute left-0 top-full z-50 mt-2 min-w-[12rem] rounded-xl border border-stone-100 bg-white py-2 opacity-0 shadow-lg transition-all duration-200 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                                    <a href="{{ route('products.index') }}" class="block px-4 py-2 text-sm text-stone-700 hover:bg-stone-50 hover:text-[var(--color-primary)]">All products</a>
                                    @foreach($navCategories as $category)
                                        <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="block px-4 py-2 text-sm text-stone-700 hover:bg-stone-50 hover:text-[var(--color-primary)]">{{ $category->name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-1 sm:gap-2">
                    <button type="button"
                            id="search-toggle"
                            class="icon-btn"
                            aria-label="Search products"
                            onclick="document.getElementById('search-panel')?.classList.toggle('hidden')">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    </button>

                    @if($shop->checkoutEnabled())
                    @php($cartCount = app(\App\Services\CartService::class)->getItemCount())
                        <button type="button"
                                class="icon-btn relative"
                                aria-label="Open cart"
                                hx-get="{{ route('cart.drawer') }}"
                                hx-target="#cart-sidebar"
                                hx-swap="innerHTML">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/></svg>
                            <span id="cart-badge"
                                  class="absolute -right-0.5 -top-0.5"
                                  data-poll-visible
                                  hx-get="{{ route('cart.badge') }}"
                                  hx-trigger="every 60s"
                                  hx-swap="innerHTML">
                                @include('store.cart.badge', ['count' => $cartCount])
                            </span>
                        </button>
                    @endif

                    <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
                       class="icon-btn"
                       aria-label="{{ auth()->check() ? 'Account' : 'Sign in' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </a>

                    <label for="mobile-nav-toggle" class="icon-btn cursor-pointer lg:hidden" aria-label="Open menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </label>
                </div>
            </div>

            <div id="search-panel" class="hidden border-t border-stone-100 pb-4 pt-3">
                <form action="{{ route('products.index') }}" method="GET" role="search">
                    <label for="header-search" class="sr-only">Search products</label>
                    <div class="relative">
                        <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search products…" class="field-input pr-11">
                        <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md bg-[var(--color-primary)] p-1.5 text-white hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2" aria-label="Submit search">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </header>

    <input type="checkbox" id="mobile-nav-toggle" class="peer hidden" aria-hidden="true">
    <label for="mobile-nav-toggle" class="fixed inset-0 z-[55] hidden cursor-pointer bg-stone-900/40 backdrop-blur-sm peer-checked:block lg:hidden" aria-hidden="true"></label>
    <nav class="fixed inset-y-0 right-0 z-[56] w-full max-w-sm translate-x-full border-l border-stone-100 bg-white p-6 shadow-2xl transition-transform duration-300 peer-checked:translate-x-0 lg:hidden" aria-label="Mobile">
        <div class="mb-8 flex items-center justify-between">
            <span class="font-display text-xl text-stone-900">{{ $settings->name() }}</span>
            <label for="mobile-nav-toggle" class="icon-btn cursor-pointer" aria-label="Close menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </label>
        </div>
        <ul class="space-y-1">
            <li><a href="{{ route('products.index') }}" class="block rounded-lg px-3 py-2.5 text-base font-medium text-stone-800 hover:bg-stone-50">Shop</a></li>
            @if(isset($navCategories))
                @foreach($navCategories as $category)
                    <li><a href="{{ route('products.index', ['category' => $category->slug]) }}" class="block rounded-lg px-3 py-2.5 text-base text-stone-600 hover:bg-stone-50 hover:text-stone-900">{{ $category->name }}</a></li>
                @endforeach
            @endif
            @auth
                <li><a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2.5 text-base text-stone-600 hover:bg-stone-50">Account</a></li>
                @if($shop->checkoutEnabled())
                    <li><a href="{{ route('orders.index') }}" class="block rounded-lg px-3 py-2.5 text-base text-stone-600 hover:bg-stone-50">Orders</a></li>
                @endif
            @else
                <li><a href="{{ route('login') }}" class="block rounded-lg px-3 py-2.5 text-base text-stone-600 hover:bg-stone-50">Sign in</a></li>
            @endauth
        </ul>
    </nav>

    <div id="toast-container" class="fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-2" aria-live="polite" aria-atomic="true">
        @if(session('success'))
            <x-alert type="success" :dismissible="true">{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" :dismissible="true">{{ session('error') }}</x-alert>
        @endif
    </div>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-auto border-t border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-3">
                <div>
                    <p class="font-display text-2xl text-stone-900">{{ $settings->name() }}</p>
                    @if($shop->tagline)
                        <p class="mt-2 text-sm text-stone-500">{{ $shop->tagline }}</p>
                    @endif
                    @if($shop->footer_text)
                        <p class="mt-3 text-sm leading-relaxed text-stone-500">{{ $shop->footer_text }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-stone-400">Explore</p>
                    <ul class="mt-4 space-y-2">
                        @foreach($settings->footerLinks() as $link)
                            <li>
                                <a href="{{ $link['url'] }}" class="text-sm text-stone-600 transition-colors hover:text-[var(--color-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2 rounded">{{ $link['label'] }}</a>
                            </li>
                        @endforeach
                        <li><a href="{{ route('products.index') }}" class="text-sm text-stone-600 transition-colors hover:text-[var(--color-primary)]">Shop all</a></li>
                    </ul>
                </div>
                <div id="contact">
                    <p class="text-xs font-semibold uppercase tracking-widest text-stone-400">Connect</p>
                    <div class="mt-4">
                        <x-shop.social-links :shop="$shop" />
                    </div>
                    @if($shop->support_email)
                        <p class="mt-4 text-sm text-stone-500">
                            <a href="mailto:{{ $shop->support_email }}" class="hover:text-[var(--color-primary)]">{{ $shop->support_email }}</a>
                        </p>
                    @endif
                </div>
            </div>
            <div class="mt-10 flex flex-col gap-2 border-t border-stone-100 pt-6 text-xs text-stone-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $settings->name() }}. All rights reserved.</p>
                @if($shop->showsPrices())
                    <p>Prices shown in NPR.</p>
                @endif
            </div>
        </div>
    </footer>

    <div id="cart-sidebar"></div>

    @stack('scripts')

    <script>
        (function () {
            const header = document.getElementById('site-header');
            const sentinel = document.getElementById('nav-sentinel');
            if (header && sentinel && 'IntersectionObserver' in window) {
                new IntersectionObserver(([e]) => {
                    header.classList.toggle('shadow-sm', !e.isIntersecting);
                    header.classList.toggle('border-stone-200', !e.isIntersecting);
                }, { threshold: 0 }).observe(sentinel);
            }

            const bar = document.getElementById('page-progress');
            if (bar) {
                document.body.addEventListener('htmx:beforeRequest', () => bar.classList.replace('scale-x-0', 'scale-x-100'));
                document.body.addEventListener('htmx:afterRequest', () => bar.classList.replace('scale-x-100', 'scale-x-0'));
            }
        })();
    </script>
</body>
</html>

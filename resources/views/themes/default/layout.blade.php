<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      style="color-scheme: light dark; @foreach($shop->cssVariables() as $var => $val){{ $var }}:{{ $val }};@endforeach">
<head>
    <x-shop.theme-init />
    <meta name="color-scheme" content="light dark">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($seo) ? $seo->title : trim($__env->yieldContent('title', $shop->name)) }}</title>
    @isset($seo)
        <x-seo :data="$seo" />
    @endisset
    @stack('head')
    <link rel="icon" href="{{ $shop->faviconUrl() ?? asset('images/bhairav-mark.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fredoka:400,500,600,700|nunito:400,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: var(--shop-font); }
        .text-shop-primary { color: var(--shop-primary); }
        .bg-shop-primary { background-color: var(--shop-primary); }
        .border-shop-primary { border-color: var(--shop-primary); }
    </style>
</head>
<body class="antialiased">

    <div class="text-[11px] tracking-[0.18em] uppercase text-white/80"
         style="background: var(--shop-secondary, #1D1D1D)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-nowrap items-center justify-center gap-x-4 sm:gap-x-6 whitespace-nowrap"
             style="font-family: var(--shop-font-display)">
            <span>Banepa · Kavre</span>
            <img src="{{ asset('images/playful/paw.svg') }}" alt="" aria-hidden="true" class="hidden h-2.5 w-2.5 opacity-40 sm:block">
            <span class="hidden sm:inline">Sun–Fri 10:00–18:00 NPT</span>
            <img src="{{ asset('images/playful/paw.svg') }}" alt="" aria-hidden="true" class="hidden h-2.5 w-2.5 opacity-40 md:block">
            <span class="hidden md:inline">Kathmandu Valley delivery</span>
            <img src="{{ asset('images/playful/paw.svg') }}" alt="" aria-hidden="true" class="hidden h-2.5 w-2.5 opacity-40 min-[380px]:block">
            <span class="hidden min-[380px]:inline">Cash on delivery</span>
        </div>
    </div>

    @include('components.shop.header')

    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 py-2">
            <x-alert type="success">{{ session('success') }}</x-alert>
        </div>
    @endif
    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 py-2">
            <x-alert type="error">{{ session('error') }}</x-alert>
        </div>
    @endif

    <main class="store-main-content max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    @include('components.shop.footer')

    <x-shop.mobile-tabbar />

    <div id="cart-sidebar"></div>
    <div id="toast-area" aria-live="polite" aria-atomic="true"></div>

    <x-shop.scroll-ui />
    <x-shop.scroll-mascot />

    @stack('overlays')

    @stack('scripts')

    <script>
        {{-- cart-drawer-open stuck on body = user thinks site died. learned after prod deploy --}}
        function closeCartDrawer() {
            const sidebar = document.getElementById('cart-sidebar');
            if (sidebar) {
                sidebar.innerHTML = '';
            }
            document.body.classList.remove('cart-drawer-open');
            document.documentElement.classList.remove('cart-drawer-open');
        }

        {{-- cart-drawer-open ONLY when .is-open — cart-effects.js handles it. this afterSwap was the freeze bug --}}

        window.addEventListener('pageshow', (event) => {
            if (! event.persisted) {
                return;
            }

            document.body.classList.remove('cart-drawer-open', 'overflow-hidden', 'overflow-y-hidden');
            document.documentElement.classList.remove('cart-drawer-open', 'overflow-hidden', 'overflow-y-hidden');
            document.querySelectorAll('.account-menu[open]').forEach((menu) => menu.removeAttribute('open'));
        });
    </script>
</body>
</html>

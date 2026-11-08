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
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|oswald:400,500,600,700&display=swap" rel="stylesheet" />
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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap justify-center gap-x-6 gap-y-1"
             style="font-family: var(--shop-font-display)">
            <span>Banepa · Kavre · Nepal</span>
            <span>Sun–Fri 10:00–18:00 NPT</span>
            <span>Kathmandu Valley delivery</span>
            <span>Cash on delivery</span>
        </div>
    </div>

    @include('components.shop.header')

    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 py-2">
            <div class="rounded px-4 py-2 bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 py-2">
            <div class="rounded px-4 py-2 bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">{{ session('error') }}</div>
        </div>
    @endif

    <main class="store-main-content max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    @include('components.shop.footer')

    <div id="cart-sidebar"></div>
    <div id="toast-area" aria-live="polite" aria-atomic="true"></div>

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

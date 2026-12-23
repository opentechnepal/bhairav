@php
    $authShop = $shop ?? app(\App\Support\ShopResolver::class)->resolveDefault();

    $shopName = $authShop?->name ?? config('app.name', 'Bhairav Pet Products');
    $shopTagline = $authShop?->tagline ?? 'Pet supplies & care from Banepa, Kavre — delivered across Kathmandu Valley & Nepal';

    $cssVars = $authShop?->cssVariables() ?? [
        '--shop-primary' => '#D91E36',
        '--shop-secondary' => '#1B1618',
        '--shop-accent' => '#FFB020',
        '--shop-font' => 'Nunito, ui-sans-serif, system-ui, sans-serif',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      style="color-scheme: light dark; @foreach($cssVars as $var => $val){{ $var }}:{{ $val }};@endforeach">
    <head>
        <x-shop.theme-init />
        <meta name="color-scheme" content="light dark">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $shopName }} — {{ __('Account') }}</title>

        <link rel="icon" href="{{ $authShop?->faviconUrl() ?? asset('images/bhairav-mark.svg?v=2') }}" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fredoka:400,500,600,700|nunito:400,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body { font-family: var(--shop-font); }
            .text-shop-primary { color: var(--shop-primary); }
            .bg-shop-primary { background-color: var(--shop-primary); }
            .border-shop-primary { border-color: var(--shop-primary); }
            .auth-submit {
                background-color: var(--shop-primary) !important;
                border-color: transparent !important;
                text-transform: none;
                letter-spacing: normal;
            }
            .auth-submit:hover { filter: brightness(1.05); }
            .auth-submit:focus { --tw-ring-color: color-mix(in srgb, var(--shop-primary) 35%, transparent); }
        </style>
    </head>
    <body class="antialiased">
        <div class="min-h-screen flex flex-col lg:flex-row relative z-10">
            {{-- Brand panel (desktop) --}}
            <aside class="hidden lg:flex lg:w-[42%] xl:w-[38%] flex-col justify-between p-10 xl:p-14 text-white relative overflow-hidden"
                   style="background: linear-gradient(145deg, var(--shop-primary), var(--shop-secondary));">
                <div class="absolute inset-0 opacity-20 pointer-events-none"
                     style="background-image: radial-gradient(circle at 20% 30%, white 0%, transparent 50%), radial-gradient(circle at 80% 70%, var(--shop-accent) 0%, transparent 45%);"></div>

                <div class="relative z-10">
                    <a href="{{ route('home') }}" class="inline-block">
                        <img
                            src="{{ $authShop?->logoUrl() ?? asset('images/bhairav-mark.svg') }}"
                            alt="{{ $shopName }}"
                            class="h-28 w-28 object-contain rounded-full p-3 bg-[#FFF8F0]/95 shadow-sm"
                            width="112"
                            height="112"
                        />
                    </a>
                    <h1 class="mt-8 text-3xl xl:text-4xl font-bold tracking-tight">{{ $shopName }}</h1>
                    <p class="mt-3 text-lg text-white/90 max-w-sm leading-relaxed">{{ $shopTagline }}</p>
                </div>

                <div class="relative z-10 space-y-4 text-sm text-white/85">
                    <p>{{ __('Handpicked products shipped across Nepal.') }}</p>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 font-medium text-white hover:underline">
                        ← {{ __('Continue shopping') }}
                    </a>
                </div>
            </aside>

            {{-- Form panel --}}
            <main class="auth-shell-main flex-1 flex flex-col justify-center items-center px-4 py-10 sm:px-6 lg:px-12 relative">
                <div class="absolute top-6 right-6 z-20">
                    <x-shop.theme-toggle />
                </div>
                <div class="w-full max-w-md">
                    {{-- Mobile brand --}}
                    <div class="lg:hidden mb-8 flex justify-center">
                        @include('auth.partials.brand', ['compact' => true])
                    </div>

                    <div class="card auth-form-card p-6 sm:p-8">
                        {{ $slot }}

                        @include('auth.partials.footer-links')
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>

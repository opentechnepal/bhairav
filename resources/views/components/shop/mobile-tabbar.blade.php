{{-- Mobile quick-nav: fixed bottom tab bar (hidden on product pages that own the bottom edge with their sticky buy bar). --}}
@php
    $tabCartCount = app(\App\Services\CartService::class)->getItemCount();
    $tabAccountHref = auth()->check() ? route('account.profile.edit') : route('login');
@endphp
<nav class="mobile-tabbar" aria-label="Quick navigation">
    <a href="{{ route('home') }}" @class(['tabbar-link', 'is-active' => request()->routeIs('home')])>
        <svg class="tabbar-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/>
        </svg>
        <span class="tabbar-label">{{ __('Home') }}</span>
    </a>

    <a href="{{ route('products.index') }}" @class(['tabbar-link', 'is-active' => request()->routeIs('products.index') || request()->routeIs('products.show')])>
        <svg class="tabbar-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
        </svg>
        <span class="tabbar-label">{{ __('Shop') }}</span>
    </a>

    <a href="{{ route('cart.index') }}" @class(['tabbar-link', 'is-active' => request()->routeIs('cart.index')])>
        <span class="relative inline-flex">
            <svg class="tabbar-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/>
            </svg>
            <span id="cart-badge-tab" class="tabbar-badge">@include('store.cart.badge', ['count' => $tabCartCount])</span>
        </span>
        <span class="tabbar-label">{{ __('Cart') }}</span>
    </a>

    <a href="{{ $tabAccountHref }}" @class(['tabbar-link', 'is-active' => request()->routeIs('account.*') || request()->routeIs('login') || request()->routeIs('register')])>
        <svg class="tabbar-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
        </svg>
        <span class="tabbar-label">{{ __('Account') }}</span>
    </a>
</nav>

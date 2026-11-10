@extends('store.layout')

@section('content')
<div class="max-w-6xl mx-auto">
    <div class="flex flex-col md:flex-row gap-8">
        <aside class="md:w-56 shrink-0">
            <nav class="account-nav card p-4 space-y-1" aria-label="Account">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] store-text-muted px-3 mb-2">My account</p>
                @if($shop->checkoutEnabled())
                    <a href="{{ route('account.orders.index') }}" class="account-nav-link {{ request()->routeIs('account.orders.*') ? 'account-nav-link--active' : '' }}">Orders</a>
                    <a href="{{ route('account.addresses.index') }}" class="account-nav-link {{ request()->routeIs('account.addresses.*') ? 'account-nav-link--active' : '' }}">Addresses</a>
                @endif
                <a href="{{ route('account.profile.edit') }}" class="account-nav-link {{ request()->routeIs('account.profile.*') ? 'account-nav-link--active' : '' }}">Profile</a>
                <form method="POST" action="{{ route('logout') }}" class="pt-2 mt-2 border-t border-[var(--shop-border)]">
                    @csrf
                    <button type="submit" class="account-nav-link w-full text-left text-red-600 hover:bg-red-50 hover:text-red-700">
                        Log out
                    </button>
                </form>
            </nav>
        </aside>
        <div class="flex-1 min-w-0">
            @if(session('success'))
                <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
            @endif
            @yield('account')
        </div>
    </div>
</div>
@endsection

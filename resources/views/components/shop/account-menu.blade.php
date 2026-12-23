@auth
<details class="account-menu relative">
    <summary
        class="account-menu-trigger btn-secondary h-10 max-w-[11rem] cursor-pointer list-none [&::-webkit-details-marker]:hidden"
        aria-haspopup="true"
    >
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" style="background: var(--shop-primary);">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </span>
        <span class="hidden sm:inline truncate">{{ auth()->user()->name }}</span>
        <svg class="h-4 w-4 shrink-0 store-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </summary>

    <div
        class="account-menu-panel absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border py-1 shadow-lg"
        style="background-color: var(--shop-surface); border-color: var(--shop-border-subtle);"
        role="menu"
    >
        <div class="border-b px-4 py-3" style="border-color: var(--shop-border-subtle);">
            <p class="truncate text-sm font-semibold store-text">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs store-text-muted">{{ auth()->user()->email }}</p>
        </div>

        <a href="{{ route('account.profile.edit') }}" class="account-menu-link" role="menuitem" onclick="this.closest('details')?.removeAttribute('open')">My account</a>

        @if($shop->checkoutEnabled())
            <a href="{{ route('account.orders.index') }}" class="account-menu-link" role="menuitem" onclick="this.closest('details')?.removeAttribute('open')">Orders</a>
            <a href="{{ route('account.addresses.index') }}" class="account-menu-link" role="menuitem" onclick="this.closest('details')?.removeAttribute('open')">Addresses</a>
            <a href="{{ route('cart.index') }}" class="account-menu-link sm:hidden" role="menuitem" onclick="this.closest('details')?.removeAttribute('open')">Cart</a>
        @endif

        @if(auth()->user()->is_admin || auth()->user()->hasAnyRole(['super_admin', 'merchant', 'marketing']))
            <a href="{{ route('filament.admin.pages.dashboard') }}" class="account-menu-link" role="menuitem" onclick="this.closest('details')?.removeAttribute('open')">Admin panel</a>
        @endif

        <div class="border-t mt-1 pt-1" style="border-color: var(--shop-border-subtle);">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="account-menu-link w-full text-left text-red-600 dark:text-red-400 hover:bg-[color-mix(in_srgb,var(--shop-danger,#dc2626)_10%,transparent)] hover:text-red-700 dark:hover:text-red-300" role="menuitem">
                    Log out
                </button>
            </form>
        </div>
    </div>
</details>
@endauth

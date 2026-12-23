<div class="cart-drawer-root">
    <div
        class="cart-drawer-overlay"
        onclick="closeCartDrawer()"
        aria-hidden="true"
    ></div>

    <aside class="cart-drawer" role="dialog" aria-modal="true" aria-label="Shopping cart">
        <div class="cart-drawer-header">
            <div>
                <h2 class="text-lg font-semibold store-text">Your cart</h2>
                <p class="text-sm store-text-muted">{{ $summary['item_count'] }} {{ Str::plural('item', $summary['item_count']) }}</p>
            </div>
            <button
                type="button"
                class="p-2 rounded-lg store-text-muted store-hover-surface"
                aria-label="Close cart"
                onclick="closeCartDrawer()"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cart-drawer-body">
            @if(!empty($couponSuccess))
                <div class="mb-4 rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] text-sm px-4 py-3 store-text-secondary">{{ $couponSuccess }}</div>
            @endif
            @if(!empty($couponError))
                <div class="mb-4 rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] text-sm px-4 py-3 text-[var(--shop-primary)]">{{ $couponError }}</div>
            @endif

            @if(empty($summary['items']))
                <div class="py-12 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full" style="background-color: var(--shop-surface-muted);">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="color: var(--shop-text-muted);" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                        </svg>
                    </span>
                    <p class="mt-4 font-medium store-text">Your cart is empty</p>
                    <p class="mt-1 text-sm store-text-muted">Add products to get started.</p>
                    <a href="{{ route('products.index') }}" class="btn-primary mt-5 inline-flex px-5 py-2.5 rounded-[10px] text-sm font-medium"
                       onclick="closeCartDrawer()">
                        Continue shopping
                    </a>
                </div>
            @else
                <ul class="space-y-0">
                    @foreach($summary['items'] as $item)
                        @php
                            $drawerItemName = strtolower($item['product']['name'] ?? '');
                            $drawerPet = match (true) {
                                str_contains($drawerItemName, 'dog'), str_contains($drawerItemName, 'puppy') => 'dog',
                                str_contains($drawerItemName, 'cat'), str_contains($drawerItemName, 'kitten') => 'cat',
                                str_contains($drawerItemName, 'bird'), str_contains($drawerItemName, 'parrot') => 'bird',
                                str_contains($drawerItemName, 'fish'), str_contains($drawerItemName, 'aquarium') => 'fish',
                                default => 'paw',
                            };
                            $drawerTint = ((int) ($item['product']['id'] ?? $item['id']) % 4) + 1;
                        @endphp
                        <li class="cart-drawer-item flex gap-3">
                            <a href="{{ route('products.show', $item['product']['slug']) }}" class="cart-drawer-thumb shrink-0 w-16 h-16 rounded-xl overflow-hidden">
                                @if($item['image_url'])
                                    <img src="{{ $item['image_url'] }}" alt="" class="w-full h-full object-cover" loading="lazy">
                                @else
                                    <span class="flex h-full w-full items-center justify-center fun-tint-{{ $drawerTint }}" aria-hidden="true">
                                        <span class="fun-pet fun-pet-{{ $drawerPet }}"></span>
                                    </span>
                                @endif
                            </a>
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('products.show', $item['product']['slug']) }}" class="font-medium store-text line-clamp-2 hover:text-shop-primary transition-colors">
                                    {{ $item['product']['name'] }}
                                </a>
                                @if($item['variant'])
                                    <p class="text-xs store-text-muted mt-0.5">{{ $item['variant']['name'] }}</p>
                                @endif
                                <p class="text-sm store-text-muted mt-1">@npr($item['unit_price'])</p>

                                <div class="mt-2 flex items-center gap-2">
                                    <div class="cart-qty-control">
                                        <button
                                            type="button"
                                            class="cart-qty-btn"
                                            aria-label="Decrease quantity"
                                            hx-patch="{{ route('cart.items.update', $item['id']) }}"
                                            hx-vals='{"quantity": {{ max(0, $item['quantity'] - 1) }}}'
                                            hx-target="#cart-sidebar"
                                            hx-swap="innerHTML"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                                            </svg>
                                        </button>
                                        <span class="cart-qty-value">{{ $item['quantity'] }}</span>
                                        <button
                                            type="button"
                                            class="cart-qty-btn"
                                            aria-label="Increase quantity"
                                            hx-patch="{{ route('cart.items.update', $item['id']) }}"
                                            hx-vals='{"quantity": {{ min(99, $item['quantity'] + 1) }}}'
                                            hx-target="#cart-sidebar"
                                            hx-swap="innerHTML"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        </button>
                                    </div>
                                    <button
                                        type="button"
                                        class="cart-remove-btn ml-auto"
                                        hx-delete="{{ route('cart.items.destroy', $item['id']) }}"
                                        hx-target="#cart-sidebar"
                                        hx-swap="innerHTML"
                                    >Remove</button>
                                </div>
                            </div>
                            <p class="text-sm font-semibold store-text shrink-0 tabular-nums">@npr($item['subtotal'])</p>
                        </li>
                    @endforeach
                </ul>

                <form
                    class="mt-6"
                    hx-post="{{ route('cart.coupon.apply') }}"
                    hx-target="#cart-sidebar"
                    hx-swap="innerHTML"
                >
                    @csrf
                    <label class="filter-label">Coupon code</label>
                    <div class="mt-2 flex gap-2">
                        <input
                            type="text"
                            name="code"
                            value="{{ $summary['coupon']['code'] ?? '' }}"
                            placeholder="Enter code"
                            class="filter-input flex-1"
                            @if($summary['coupon']) readonly @endif
                        >
                        @if($summary['coupon'])
                            <button
                                type="button"
                                class="btn-secondary shrink-0"
                                hx-delete="{{ route('cart.coupon.remove') }}"
                                hx-target="#cart-sidebar"
                                hx-swap="innerHTML"
                            >Remove</button>
                        @else
                            <button type="submit" class="btn-secondary shrink-0">Apply</button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        @if(!empty($summary['items']))
            <div class="cart-drawer-footer">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between store-text-muted">
                        <dt>Subtotal</dt>
                        <dd class="tabular-nums">@npr($summary['subtotal'])</dd>
                    </div>
                    @if($summary['discount_amount'] > 0)
                        <div class="flex justify-between text-green-700 dark:text-green-400">
                            <dt>Discount</dt>
                            <dd class="tabular-nums">−@npr($summary['discount_amount'])</dd>
                        </div>
                    @endif
                    @if($summary['tax_amount'] > 0)
                        <div class="flex justify-between store-text-muted">
                            <dt>Tax</dt>
                            <dd class="tabular-nums">@npr($summary['tax_amount'])</dd>
                        </div>
                    @endif
                    <div class="flex justify-between store-text-muted text-xs">
                        <dt>Shipping</dt>
                        <dd>Calculated at checkout</dd>
                    </div>
                    <div class="cart-drawer-total flex justify-between text-base font-semibold store-text pt-3">
                        <dt>Estimated total</dt>
                        <dd class="tabular-nums text-shop-primary">@npr($summary['total'])</dd>
                    </div>
                </dl>

                <a href="{{ route('checkout.show') }}" class="mt-4 w-full btn-primary py-3 rounded-[10px] font-semibold text-center block">
                    Checkout
                </a>
                @php
                    $drawerCurrentUrl = (string) request()->header('HX-Current-URL', '');
                    $isCartPage = str_contains($drawerCurrentUrl, '/cart') && ! str_contains($drawerCurrentUrl, '/cart/drawer');
                @endphp
                @unless($isCartPage)
                    <a href="{{ route('cart.index') }}" class="mt-2 w-full block border py-3 rounded-[10px] text-center text-sm font-medium transition-colors hover:border-shop-primary"
                       style="border-color: var(--shop-border); color: var(--shop-text-secondary);">
                        View cart
                    </a>
                @endunless
                <a href="{{ route('products.index') }}" class="mt-3 block text-center text-sm store-text-muted underline underline-offset-4 transition-colors hover:text-shop-primary"
                   onclick="closeCartDrawer()">
                    Continue shopping
                </a>
            </div>
        @endif
    </aside>

    <span id="cart-badge" hx-swap-oob="innerHTML">@include('store.cart.badge', ['count' => $summary['item_count']])</span>
</div>

<div id="cart-summary" class="card mt-6 p-6 lg:sticky lg:top-28 lg:mt-0">
    <h2 class="text-sm font-semibold uppercase tracking-wide store-text-muted">Order summary</h2>

    <dl class="mt-4 space-y-2 text-sm">
        <div class="flex justify-between">
            <dt class="store-text-muted">Subtotal</dt>
            <dd class="tabular-nums store-text">@npr($summary['subtotal'])</dd>
        </div>

        @if($summary['discount_amount'] > 0)
            <div class="flex justify-between">
                <dt class="store-text-muted">Discount</dt>
                <dd class="tabular-nums" style="color: var(--shop-accent);">−@npr($summary['discount_amount'])</dd>
            </div>
        @endif

        @if(($summary['tax_amount'] ?? 0) > 0)
            <div class="flex justify-between">
                <dt class="store-text-muted">Tax</dt>
                <dd class="tabular-nums store-text">@npr($summary['tax_amount'])</dd>
            </div>
        @endif

        <div class="flex justify-between text-xs">
            <dt class="store-text-muted">Shipping</dt>
            <dd class="store-text-muted">Calculated at checkout</dd>
        </div>

        <div class="flex justify-between border-t pt-3 text-base font-semibold store-text" style="border-color: var(--shop-border-subtle);">
            <dt>Total</dt>
            <dd class="tabular-nums">@npr($summary['total'])</dd>
        </div>
    </dl>

    <div class="mt-5">
        @if(!empty($summary['coupon']['code']))
            <div class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm" style="background-color: var(--shop-surface-muted); color: var(--shop-text-secondary);">
                <span class="min-w-0 truncate">
                    Coupon <strong class="font-semibold">{{ $summary['coupon']['code'] }}</strong> applied
                </span>
                <form action="{{ route('cart.coupon.remove') }}" method="POST" class="shrink-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs underline underline-offset-4 hover:brightness-90">
                        Remove
                    </button>
                </form>
            </div>
        @else
            <form action="{{ route('cart.coupon.apply') }}" method="POST">
                @csrf
                <label class="filter-label" for="cart-coupon-code">Coupon code</label>
                <div class="mt-2 flex gap-2">
                    <input
                        id="cart-coupon-code"
                        type="text"
                        name="code"
                        placeholder="Enter code"
                        autocomplete="off"
                        class="filter-input flex-1"
                    >
                    <button type="submit" class="btn-secondary shrink-0 px-4 text-sm">Apply</button>
                </div>
            </form>
        @endif
    </div>

    <a href="{{ route('checkout.show') }}" class="btn-primary mt-5 block w-full py-3 rounded-[10px] text-center font-semibold">
        Checkout
    </a>

    <a href="{{ route('products.index') }}" class="mt-3 block text-center text-sm store-text-muted underline underline-offset-4 transition-colors hover:text-shop-primary">
        Continue shopping
    </a>
</div>

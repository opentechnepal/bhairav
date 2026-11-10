<div class="card p-6 sticky top-24" id="order-summary">
    <h2 class="font-semibold text-lg mb-4">Order total</h2>

    <form
        class="mb-4"
        action="{{ route('checkout.coupon.apply') }}"
        method="POST"
        hx-post="{{ route('checkout.coupon.apply') }}"
        hx-target="#order-summary"
        hx-swap="outerHTML"
    >
        @csrf
        <label class="text-sm font-medium">Coupon code</label>
        <div class="mt-2 flex gap-2">
            <input type="text" name="code" value="{{ $summary['coupon']['code'] ?? '' }}" placeholder="Enter code" class="filter-input flex-1" @if($summary['coupon'] ?? null) readonly @endif>
            @if($summary['coupon'] ?? null)
                <button type="button" class="btn-secondary shrink-0 text-sm" hx-delete="{{ route('checkout.coupon.remove') }}" hx-target="#order-summary" hx-swap="outerHTML">Remove</button>
            @else
                <button type="submit" class="btn-secondary shrink-0 text-sm">Apply</button>
            @endif
        </div>
        @if(!empty($couponError))
            <p class="text-[var(--shop-primary)] text-sm mt-2">{{ $couponError }}</p>
        @endif
    </form>

    <dl class="text-sm space-y-2">
        <div class="flex justify-between"><dt>Subtotal</dt><dd>@npr($summary['subtotal'])</dd></div>
        @if($summary['discount_amount'] > 0)
            <div class="flex justify-between text-[var(--shop-accent)]"><dt>Discount</dt><dd>−@npr($summary['discount_amount'])</dd></div>
        @endif
        <div class="flex justify-between"><dt>Shipping</dt><dd>@npr($summary['shipping_cost'])</dd></div>
        @if($summary['tax_amount'] > 0)
            <div class="flex justify-between"><dt>Tax</dt><dd>@npr($summary['tax_amount'])</dd></div>
        @endif
        <div class="flex justify-between font-semibold text-lg pt-3 border-t border-[var(--shop-border)]">
            <dt>Total</dt><dd>@npr($summary['total'])</dd>
        </div>
    </dl>

    <a href="{{ route('checkout.address') }}" class="mt-3 block text-center text-sm text-shop-primary hover:underline">← Change address</a>
</div>

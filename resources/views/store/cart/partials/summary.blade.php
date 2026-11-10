<div id="cart-summary" class="mt-6 card p-6 max-w-md ml-auto">
    <dl class="space-y-2 text-sm">
        <div class="flex justify-between"><dt>Subtotal</dt><dd>@npr($summary['subtotal'])</dd></div>
        @if($summary['discount_amount'] > 0)
            <div class="flex justify-between text-[var(--shop-accent)]"><dt>Discount</dt><dd>−@npr($summary['discount_amount'])</dd></div>
        @endif
        <div class="flex justify-between font-semibold text-base pt-2 border-t"><dt>Total</dt><dd>@npr($summary['total'])</dd></div>
    </dl>
    <div class="mt-4 flex justify-end">
        <a href="{{ route('checkout.show') }}" class="btn-primary px-6 py-2.5 rounded-[10px] font-medium">Checkout</a>
    </div>
</div>

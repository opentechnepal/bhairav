<div class="space-y-4">
    @if($summary['coupon'] && $summary['discount_type'] === 'free_shipping')
        <div class="flex items-center gap-2 p-4 bg-green-50 border border-green-200 rounded-lg">
            <span class="text-green-700 font-medium">✓ Free shipping applied</span>
            <span class="text-sm text-green-600">Coupon: {{ $summary['coupon']['code'] }}</span>
        </div>
    @else
        <div class="flex justify-between items-center p-4 bg-[var(--shop-surface-muted)] rounded-lg">
            <div>
                <p class="font-medium">Standard delivery</p>
                <p class="text-sm store-text-muted">Zone-based flat rate shipping</p>
            </div>
            <p class="font-semibold">@npr($summary['shipping_cost'])</p>
        </div>
    @endif

    <div class="text-sm store-text-secondary space-y-1 pt-2 border-t">
        <div class="flex justify-between"><span>Subtotal</span><span>@npr($summary['subtotal'])</span></div>
        @if($summary['discount_amount'] > 0)
            <div class="flex justify-between text-green-600"><span>Discount</span><span>-@npr($summary['discount_amount'])</span></div>
        @endif
        <div class="flex justify-between"><span>Shipping</span><span>@npr($summary['shipping_cost'])</span></div>
        @if($summary['tax_amount'] > 0)
            <div class="flex justify-between"><span>Tax</span><span>@npr($summary['tax_amount'])</span></div>
        @endif
        <div class="flex justify-between font-semibold text-base pt-2"><span>Total</span><span>@npr($summary['total'])</span></div>
    </div>
</div>

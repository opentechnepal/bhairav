@php
    $shop ??= app(\App\Support\ShopContext::class)->get()->load('manualPaymentMethods');
@endphp
<div class="grid md:grid-cols-2 gap-6">
    <div>
        <h3 class="font-medium mb-3">Order items</h3>
        <ul class="space-y-3">
            @foreach($summary['items'] as $item)
                <li class="flex justify-between text-sm">
                    <span>{{ $item['product']['name'] }} @if($item['variant'])<span class="store-text-muted">({{ $item['variant']['name'] }})</span>@endif × {{ $item['quantity'] }}</span>
                    <span>@npr($item['subtotal'])</span>
                </li>
            @endforeach
        </ul>
    </div>
    <div>
        <h3 class="font-medium mb-3">Order total</h3>
        <div class="text-sm space-y-1 mb-6">
            <div class="flex justify-between"><span>Subtotal</span><span>@npr($summary['subtotal'])</span></div>
            @if($summary['discount_amount'] > 0)
                <div class="flex justify-between text-green-600"><span>Discount</span><span>-@npr($summary['discount_amount'])</span></div>
            @endif
            <div class="flex justify-between"><span>Shipping</span><span>@npr($summary['shipping_cost'])</span></div>
            @if($summary['tax_amount'] > 0)
                <div class="flex justify-between"><span>Tax</span><span>@npr($summary['tax_amount'])</span></div>
            @endif
            <div class="flex justify-between font-semibold text-lg pt-2 border-t"><span>Total</span><span>@npr($summary['total'])</span></div>
        </div>

        <h3 class="font-medium mb-3">Payment method</h3>
        <div class="space-y-2">
            @if(in_array('cod', $gateways) || true)
                <label class="flex items-center gap-2">
                    <input type="radio" name="payment_method" value="cod" checked required>
                    Cash on Delivery
                </label>
            @endif
            @if(in_array('manual', $gateways))
                <label class="flex items-center gap-2">
                    <input type="radio" name="payment_method" value="bank_transfer" id="payment-manual">
                    {{ $shop->manualPaymentLabel() }}
                </label>
                <div id="manual-payment-details" class="hidden ml-4 space-y-3 border-l-2 border-[var(--shop-border)] pl-4">
                    @include('store.partials.manual-payment-methods', ['shop' => $shop])
                </div>
            @endif
            @if(in_array('esewa', $gateways))
                <label class="flex items-center gap-2">
                    <input type="radio" name="payment_method" value="esewa">
                    eSewa
                </label>
            @endif
            @if(in_array('khalti', $gateways))
                <label class="flex items-center gap-2">
                    <input type="radio" name="payment_method" value="khalti">
                    Khalti
                </label>
            @endif
        </div>

        <div class="mt-4">
            <label class="block text-sm font-medium mb-1">Order notes (optional)</label>
            <textarea name="notes" rows="2" class="input-field" placeholder="Delivery instructions…"></textarea>
        </div>
    </div>
</div>

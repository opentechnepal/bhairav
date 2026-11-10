@php
    $valueProps = $settings->valueProps();
    $deliveryProp = collect($valueProps)->firstWhere('icon', 'truck');
    $returnsProp = collect($valueProps)->firstWhere('icon', 'heart');
@endphp

<div class="space-y-6 text-sm store-text-secondary">
    <section>
        <h3 class="font-semibold store-text mb-2">Shipping</h3>
        <p>{{ $deliveryProp['text'] ?? 'We deliver across Nepal with careful packaging on every order.' }}</p>
        @if($shop->shipping_flat_rate)
            <p class="mt-2 store-text-secondary">Standard flat rate: <strong>@npr($shop->shipping_flat_rate)</strong> (zone rates may apply).</p>
        @endif
        @if($shop->support_phone)
            <p class="mt-2">Questions? Call <a href="tel:{{ $shop->support_phone }}" class="text-shop-primary hover:underline">{{ $shop->support_phone }}</a></p>
        @endif
    </section>

    <section>
        <h3 class="font-semibold store-text mb-2">Returns</h3>
        <p>{{ $returnsProp['text'] ?? 'Contact us within 7 days of delivery if something is not right — we will make it right.' }}</p>
        @if($shop->support_email)
            <p class="mt-2">Email <a href="mailto:{{ $shop->support_email }}" class="text-shop-primary hover:underline">{{ $shop->support_email }}</a></p>
        @endif
    </section>
</div>

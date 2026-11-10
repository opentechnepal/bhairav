@props(['shop'])

@php
    $points = [
        [
            'title' => 'Valley-wide delivery',
            'copy' => 'Based in Banepa, Kavre. Delivery across the Kathmandu Valley and courier to the rest of Nepal.',
        ],
        [
            'title' => 'Pay the way you prefer',
            'copy' => 'eSewa, Khalti, bank transfer, or cash on delivery. Online payments are verified with the gateway before your order is confirmed.',
        ],
        [
            'title' => 'Genuine, sealed products',
            'copy' => 'Packaged food and supplies from established distributors, stored properly and rotated by expiry date.',
        ],
        [
            'title' => 'Straightforward returns',
            'copy' => 'Wrong or damaged item? Contact us within 48 hours of delivery and we will replace it or refund you.',
        ],
    ];
@endphp

<section class="mb-12" data-reveal aria-label="Why shop with us">
    <h2 class="sr-only">Why shop with us</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($points as $point)
            <div class="rounded-xl border p-5" style="border-color: var(--shop-border); background: var(--shop-surface);">
                <span class="mb-3 block h-0.5 w-6" style="background: var(--shop-primary)"></span>
                <h3 class="text-base font-semibold store-text">{{ $point['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed store-text-muted">{{ $point['copy'] }}</p>
            </div>
        @endforeach
    </div>
</section>

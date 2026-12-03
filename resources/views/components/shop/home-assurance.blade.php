@props(['shop'])

@php
    $assureIcons = ['truck', 'card', 'shield', 'return'];
    $assureTints = ['--fun-teal', '--fun-mango', '--fun-sky', '--fun-pink'];
    $assurePaths = [
        'truck' => 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
        'card' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
        'shield' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
        'return' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99',
    ];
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
            <div class="assure-card group rounded-xl border p-5" style="border-color: var(--shop-border); background: var(--shop-surface);" data-reveal data-reveal-stagger="{{ $loop->index }}">
                <span class="assure-icon mb-3 flex h-10 w-10 items-center justify-center rounded-full" style="background: color-mix(in srgb, var({{ $assureTints[$loop->index % 4] }}) 15%, var(--shop-surface)); color: var({{ $assureTints[$loop->index % 4] }})">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $assurePaths[$assureIcons[$loop->index % 4]] }}"/>
                    </svg>
                </span>
                <h3 class="text-base font-semibold store-text">{{ $point['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed store-text-muted">{{ $point['copy'] }}</p>
            </div>
        @endforeach
    </div>
</section>

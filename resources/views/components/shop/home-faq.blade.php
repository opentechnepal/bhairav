@props(['shop'])

@php
    $faqs = [
        [
            'q' => 'Where do you deliver?',
            'a' => 'We are based in Banepa, Kavre and deliver across the Kathmandu Valley. For the rest of Nepal we send orders by courier. Delivery charges are calculated at checkout based on your zone.',
        ],
        [
            'q' => 'What payment methods can I use?',
            'a' => 'eSewa, Khalti, bank transfer, or cash on delivery. Online payments are confirmed with the gateway before your order is marked paid, so you will never be charged twice for the same order.',
        ],
        [
            'q' => 'How do I choose the right size or bag weight?',
            'a' => 'Each product page lists the available weights and sizes with their prices. For collars and harnesses, measure your dog’s neck or chest first. If you are unsure, contact us and we will help you pick.',
        ],
        [
            'q' => 'Can I return or exchange a product?',
            'a' => 'Unopened items can be returned within 48 hours of delivery. If something arrives damaged or is not what you ordered, we replace it or refund you. Opened food bags cannot be returned for hygiene reasons.',
        ],
        [
            'q' => 'Can I visit the shop in person?',
            'a' => 'Yes. We are in Banepa, Kavre, open Sunday to Friday, 10:00–18:00 NPT. Call or message us before visiting if you want a specific item set aside.',
        ],
    ];
@endphp

<section class="mb-4" data-reveal aria-label="Frequently asked questions">
    <h2 class="section-title mb-6">Common questions</h2>
    <div class="space-y-3">
        @foreach($faqs as $faq)
            <details class="rounded-xl border px-5 py-4" style="border-color: var(--shop-border); background: var(--shop-surface);">
                <summary class="cursor-pointer list-none text-sm font-semibold store-text [&::-webkit-details-marker]:hidden">
                    {{ $faq['q'] }}
                </summary>
                <p class="mt-3 text-sm leading-relaxed store-text-muted">{{ $faq['a'] }}</p>
            </details>
        @endforeach
    </div>
</section>

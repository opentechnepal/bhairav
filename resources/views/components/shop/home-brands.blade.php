@php
    $brands = ['Royal Canin', 'Pedigree', 'Whiskas', 'KONG', 'Me-O', 'Drools', 'JerHigh', 'AquaNest'];
@endphp

<section class="mb-12" data-reveal aria-label="Brands we stock">
    <p class="mb-4 text-[11px] font-semibold uppercase tracking-[0.12em] store-text-muted">Brands we stock</p>
    <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
        @foreach($brands as $brand)
            <a href="{{ route('products.index', ['q' => $brand]) }}"
               class="inline-flex items-center rounded-full border border-[var(--shop-border)] bg-[var(--shop-surface)] px-4 py-2 text-sm sm:text-base font-semibold store-text-secondary shadow-[0_2px_0_var(--shop-border)] transition duration-150 hover:-translate-y-0.5 hover:border-[var(--shop-primary)] hover:text-shop-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--shop-primary)] focus-visible:ring-offset-2"
               style="font-family: var(--shop-font-display)">
                {{ $brand }}
            </a>
        @endforeach
    </div>
</section>

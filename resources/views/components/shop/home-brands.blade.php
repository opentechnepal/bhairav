@php
    $brands = ['Royal Canin', 'Pedigree', 'Whiskas', 'KONG', 'Me-O', 'Drools', 'JerHigh', 'AquaNest'];
@endphp

<section class="mb-12" data-reveal aria-label="Brands we stock">
    <p class="mb-4 text-[11px] font-semibold uppercase tracking-[0.12em] store-text-muted">Brands we stock</p>
    <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
        @foreach($brands as $brand)
            <a href="{{ route('products.index', ['q' => $brand]) }}"
               class="text-lg font-semibold store-text-muted transition hover:text-shop-primary"
               style="font-family: var(--shop-font-display)">
                {{ $brand }}
            </a>
        @endforeach
    </div>
</section>

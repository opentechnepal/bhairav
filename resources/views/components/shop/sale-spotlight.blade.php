@props(['shop', 'maxDiscount' => null])

<section class="sale-spotlight" data-reveal>
    <div class="sale-spotlight-inner">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-shop-primary mb-1">Limited time</p>
            <h2 class="sale-spotlight-title">
                @if($maxDiscount)
                    Up to {{ $maxDiscount }}% off pet essentials
                @else
                    Special offers live now
                @endif
            </h2>
            <p class="text-sm store-text-muted mt-1">Stock up on everyday care before the offer ends — prices update in real time.</p>
        </div>
        <a href="{{ route('products.index', ['on_sale' => 1]) }}" class="btn-primary h-11 px-6 rounded-xl text-sm font-semibold shrink-0 self-start sm:self-center">
            Shop deals →
        </a>
    </div>
</section>

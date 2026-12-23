@props(['shop', 'maxDiscount' => null])

<section class="sale-spotlight" data-reveal>
    <div class="sale-spotlight-inner">
        <div>
            <div class="mb-1.5 flex flex-wrap items-center gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-shop-primary">Limited time</p>
                @if((int) $maxDiscount > 0)
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                          style="border-color: color-mix(in srgb, var(--fun-mango) 55%, var(--shop-border)); background-color: color-mix(in srgb, var(--fun-mango) 18%, var(--shop-surface)); color: var(--shop-text);">
                        Up to {{ (int) $maxDiscount }}% off
                    </span>
                @endif
            </div>
            <h2 class="sale-spotlight-title">
                Save on everyday pet essentials
            </h2>
            <p class="text-sm store-text-muted mt-1">Handpicked savings on trusted food, treats, and everyday essentials — delivered across the Valley and nationwide.</p>
        </div>
        <a href="{{ route('products.index', ['on_sale' => 1]) }}" class="btn-primary h-11 px-6 rounded-[10px] text-sm font-semibold shrink-0 self-start sm:self-center">
            Shop deals →
        </a>
    </div>
</section>

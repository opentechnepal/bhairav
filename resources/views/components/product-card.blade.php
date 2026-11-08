@props(['product', 'rating' => null, 'ratingCount' => null, 'revealStagger' => null])

@php
    $shop = $shop ?? app(\App\Support\ShopContext::class)->shop();
    $discount = $product->discountPercentage();
@endphp

<article
    @class(['group card card-hover flex flex-col overflow-hidden'])
    @if($revealStagger !== null) data-reveal data-reveal-stagger="{{ $revealStagger }}" @endif
>
    <a href="{{ route('products.show', $product->slug) }}" class="product-card-media">
        <img
            src="{{ $product->imageUrl() }}"
            alt="{{ $product->name }}"
            class="product-card-image h-full w-full object-cover"
            loading="lazy"
        >
        @if($discount)
            <span class="badge-sale absolute left-3 top-3" aria-label="{{ $discount }} percent off">{{ $discount }}% OFF</span>
        @endif
        @if(!$product->inStock())
            <x-badge color="gray" class="absolute right-3 top-3">Sold out</x-badge>
        @endif
    </a>

    <div class="product-card-body">
        @if($product->category)
            <p class="mb-1 text-xs font-medium uppercase tracking-wider store-text-muted">{{ $product->category->name }}</p>
        @endif

        <a href="{{ route('products.show', $product->slug) }}" class="font-medium leading-snug store-text transition-colors hover:text-[var(--color-primary)] line-clamp-2">
            {{ $product->name }}
        </a>

        @if($rating !== null)
            <x-rating :value="$rating" :count="$ratingCount" class="mt-2" />
        @endif

        @if($shop->showsPrices())
            <div class="mt-2 flex items-baseline gap-2">
                <p class="text-lg font-semibold store-text">@npr($product->price)</p>
                @if($product->compare_price && $product->compare_price > $product->price)
                    <p class="text-sm store-text-muted line-through">@npr($product->compare_price)</p>
                @endif
            </div>
        @else
            <p class="mt-2 text-sm store-text-muted">Price on request</p>
        @endif

        @if($product->track_stock && ! $product->hasActiveVariants() && $product->inStock())
            @php
                $stockQty = $product->stock_quantity;
                $stockCap = max($stockQty, $product->low_stock_threshold * 4, 10);
                $stockPct = min(100, (int) round(($stockQty / $stockCap) * 100));
                $stockLevel = $product->stockStatus() === 'low_stock' ? 'low' : ($stockPct < 60 ? 'mid' : 'high');
            @endphp
            <div class="product-stock-bar" aria-hidden="true">
                <div class="product-stock-fill product-stock-fill--{{ $stockLevel }}" style="width: {{ $stockPct }}%"></div>
            </div>
            @if($product->stockStatus() === 'low_stock')
                <p class="product-stock-label">Only {{ $stockQty }} left!</p>
            @endif
        @endif

        <div class="mt-auto pt-4">
            <x-product-add-to-cart :product="$product" />
        </div>
    </div>
</article>

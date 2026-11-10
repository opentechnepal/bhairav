@props(['product', 'rating' => null, 'ratingCount' => null, 'revealStagger' => null])

@php
    $shop = $shop ?? app(\App\Support\ShopContext::class)->shop();
    $price = (float) $product->price;
    $compare = (float) ($product->compare_price ?? 0);
    $savings = $compare > $price ? $compare - $price : 0;
    $primaryImage = $product->primaryImage();
    $hasImage = $primaryImage !== null
        && ! (str_starts_with($primaryImage->path, 'products/') && str_ends_with($primaryImage->path, '.svg'));
    $imageUrl = $hasImage ? \App\Support\MediaUrl::fromPublicDisk($primaryImage->path) : null;
    $lowStock = $product->track_stock
        && ! $product->hasActiveVariants()
        && $product->inStock()
        && $product->stockStatus() === 'low_stock';
@endphp

<article
    @class(['product-card group'])
    @if($revealStagger !== null) data-reveal data-reveal-stagger="{{ $revealStagger }}" @endif
>
    <a href="{{ route('products.show', $product->slug) }}" class="product-card-media" data-fly-source aria-label="{{ $product->name }}">
        @if($hasImage)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $primaryImage?->alt_text ?? $product->name }}"
                class="product-card-image"
                loading="lazy"
            >
        @else
            {{-- Designed empty state: no grey boxes, crest watermark at 8% instead. --}}
            <span class="product-card-placeholder" aria-hidden="true">
                <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" class="product-card-placeholder-crest">
            </span>
        @endif

        @if($savings > 0)
            <span class="badge-sale" aria-label="{{ __('On sale') }}">{{ __('Sale') }}</span>
        @endif

        @if(! $product->inStock())
            <span class="product-card-oos">{{ __('Sold out') }}</span>
        @endif
    </a>

    <div class="product-card-body">
        @if($product->category)
            <p class="product-card-category">{{ $product->category->name }}</p>
        @endif

        <a href="{{ route('products.show', $product->slug) }}" class="product-card-name">
            {{ $product->name }}
        </a>

        @if($rating !== null)
            <x-rating :value="$rating" :count="$ratingCount" class="mt-2" />
        @endif

        @if($shop->showsPrices())
            <div class="product-card-price">
                @if($savings > 0)
                    <span class="product-card-price-sale">@npr($product->price)</span>
                    <span class="product-card-price-compare">@npr($product->compare_price)</span>
                @else
                    <span class="product-card-price-regular">@npr($product->price)</span>
                @endif
            </div>
            @if($savings > 0)
                <p class="product-card-save">{{ __('Save') }} {{ \App\Helpers\MoneyHelper::formatCompact($savings) }}</p>
            @endif
        @else
            <p class="product-card-save">{{ __('Price on request') }}</p>
        @endif

        @if($product->inStock() && $product->track_stock && ! $product->hasActiveVariants())
            <p @class(['product-card-stock', 'product-card-stock--low' => $lowStock])>
                <span class="product-card-stock-dot" aria-hidden="true"></span>
                {{ $lowStock ? __('Only :count left', ['count' => $product->stock_quantity]) : __('In stock') }}
            </p>
        @endif

        <div class="mt-auto pt-4">
            <x-product-add-to-cart :product="$product" legacy />
        </div>
    </div>
</article>

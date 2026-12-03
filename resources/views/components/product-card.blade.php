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
    $categoryName = strtolower($product->category?->name ?? '');
    $petSilhouette = match (true) {
        str_contains($categoryName, 'dog') => 'dog',
        str_contains($categoryName, 'cat') => 'cat',
        str_contains($categoryName, 'bird'), str_contains($categoryName, 'small') => 'bird',
        str_contains($categoryName, 'fish'), str_contains($categoryName, 'aquarium') => 'fish',
        default => 'paw',
    };
    $placeholderTint = ($product->id % 4) + 1;
    $lowStock = $product->track_stock
        && ! $product->hasActiveVariants()
        && $product->inStock()
        && $product->stockStatus() === 'low_stock';
@endphp

<article
    @class(['product-card group'])
    @if($revealStagger !== null) data-reveal data-reveal-stagger="{{ $revealStagger }}" @endif
>
    <div class="product-card-media">
        <a href="{{ route('products.show', $product->slug) }}" class="product-card-media-link" data-fly-source aria-label="{{ $product->name }}">
            @if($hasImage)
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $primaryImage?->alt_text ?? $product->name }}"
                    class="product-card-image"
                    loading="lazy"
                >
            @else
                {{-- Playful placeholder: pastel tint + pet silhouette until real photos arrive. --}}
                <span class="product-card-placeholder fun-tint-{{ $placeholderTint }}" aria-hidden="true">
                    <span class="fun-pet fun-pet-{{ $petSilhouette }}"></span>
                </span>
            @endif
        </a>

        @if($savings > 0)
            <span class="badge-sale" aria-label="{{ __('On sale') }}">{{ __('Sale') }}</span>
        @endif

        @if(! $product->inStock())
            <span class="product-card-oos">{{ __('Sold out') }}</span>
        @elseif($shop->checkoutEnabled())
            <button type="button" class="product-card-quick" data-quick-add aria-label="{{ __('Quick add :product', ['product' => $product->name]) }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </button>
        @endif
    </div>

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

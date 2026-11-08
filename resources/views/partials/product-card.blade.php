@props(['product'])
@php($shop = $shop ?? app(\App\Support\ShopContext::class)->shop())
@php($discount = $product->discountPercentage())
<article class="product-card group relative">
    <a href="{{ route('products.show', $product->slug) }}" class="product-card-media block relative overflow-hidden">
        <img
            src="{{ $product->imageUrl() }}"
            alt="{{ $product->primaryImage()?->alt_text ?? $product->name }}"
            loading="lazy"
            class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500 ease-out"
        >
        @if($discount)
            <span class="badge-sale absolute top-3 left-3" aria-label="{{ $discount }} percent off">{{ $discount }}% OFF</span>
        @endif
        @if(!$product->inStock())
            <div class="absolute inset-0 bg-gray-900/50 flex items-center justify-center">
                <span class="badge bg-white text-gray-900 font-semibold px-3 py-1">Out of stock</span>
            </div>
        @endif
    </a>
    <div class="product-card-body">
        @if($product->category)
            <span class="badge-category w-fit mb-2">{{ $product->category->name }}</span>
        @endif
        <a href="{{ route('products.show', $product->slug) }}" class="font-semibold text-gray-900 leading-snug hover:text-shop-primary line-clamp-2">
            {{ $product->name }}
        </a>
        @if($shop->showsPrices())
            <div class="mt-2 flex items-baseline gap-2">
                <p class="text-lg font-bold text-shop-primary">@npr($product->price)</p>
                @if($product->compare_price && $product->compare_price > $product->price)
                    <p class="text-sm text-gray-400 line-through">@npr($product->compare_price)</p>
                @endif
            </div>
        @endif
        <div class="mt-auto pt-4">
            <x-product-add-to-cart :product="$product" legacy />
        </div>
    </div>
</article>

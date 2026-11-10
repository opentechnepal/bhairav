@extends('store.layout')

@php
    use App\Helpers\MoneyHelper;

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Products', 'item' => route('products.index')],
    ];
    if ($product->category) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $product->category->name,
            'item' => route('products.index', ['category' => $product->category->slug]),
        ];
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 4,
            'name' => $product->name,
            'item' => route('products.show', $product->slug),
        ];
    } else {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $product->name,
            'item' => route('products.show', $product->slug),
        ];
    }

    $galleryImages = $product->images->map(fn ($image) => [
        'url' => asset('storage/'.$image->path),
    ]);
    if ($galleryImages->isEmpty()) {
        $galleryImages = collect([['url' => asset('images/product-placeholder.svg')]]);
    }

    $hasVariants = $product->variants->isNotEmpty();
    $variantsForJs = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'name' => $v->name,
        'priceFormatted' => MoneyHelper::format($v->effectivePrice()),
        'stock' => $v->stock_quantity,
        'inStock' => $v->stock_quantity > 0,
    ])->values();
@endphp

@push('structured-data')
@php
    $productStructuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $seo->description,
                'image' => $product->imageUrl(),
                'sku' => $product->sku,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => route('products.show', $product->slug),
                    'priceCurrency' => config('shop.currency', 'NPR'),
                    'price' => (string) $product->price,
                    'availability' => $product->inStock()
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ],
        ],
    ];
@endphp
<script type="application/ld+json">
{!! json_encode($productStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}
</script>
@endpush

@section('content')
<nav class="text-sm store-text-muted mb-6">
    <a href="{{ route('home') }}" class="hover:text-shop-primary">Home</a>
    <span class="mx-2">/</span>
    <a href="{{ route('products.index') }}" class="hover:text-shop-primary">Products</a>
    @if($product->category)
        <span class="mx-2">/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-shop-primary">{{ $product->category->name }}</a>
    @endif
</nav>

<div class="grid md:grid-cols-2 gap-10"
     x-data="{
         images: @js($galleryImages),
         activeImage: 0,
         hasVariants: @js($hasVariants),
         variants: @js($variantsForJs),
         selectedVariantId: '',
         basePriceFormatted: @js(MoneyHelper::format($product->price)),
         baseStock: @js($product->stock_quantity),
         productInStock: @js($product->inStock()),
         get selectedVariant() {
             if (!this.hasVariants || !this.selectedVariantId) return null;
             return this.variants.find(v => String(v.id) === String(this.selectedVariantId));
         },
         get displayPriceFormatted() {
             return this.selectedVariant ? this.selectedVariant.priceFormatted : this.basePriceFormatted;
         },
         get availableStock() {
             if (this.hasVariants) return this.selectedVariant ? this.selectedVariant.stock : 0;
             return this.baseStock;
         },
         get inStock() {
             if (this.hasVariants) return this.selectedVariant ? this.selectedVariant.inStock : false;
             return this.productInStock;
         },
         get canAddToCart() {
             if (this.hasVariants) return this.selectedVariantId !== '' && this.inStock;
             return this.productInStock;
         },
         get stockMessage() {
             if (this.hasVariants && !this.selectedVariantId) return 'Select an option to see availability';
             if (this.inStock) return `In stock (${this.availableStock} available)`;
             return 'Out of stock';
         }
     }">
    <div data-reveal>
        <div class="card overflow-hidden aspect-square product-gallery-zoom">
            <img :src="images[activeImage].url" alt="{{ $product->name }}" class="w-full h-full object-cover">
        </div>
        <template x-if="images.length > 1">
            <div class="mt-3 flex gap-2 flex-wrap justify-center">
                <template x-for="(image, index) in images" :key="index">
                    <button type="button"
                            @click="activeImage = index"
                            class="w-16 h-16 rounded-lg overflow-hidden border-2 transition-colors"
                            :class="activeImage === index ? 'border-[var(--shop-primary)]' : 'border-transparent opacity-70 hover:opacity-100'">
                        <img :src="image.url" alt="" class="w-full h-full object-cover">
                    </button>
                </template>
            </div>
        </template>
    </div>
    <div data-reveal data-reveal-stagger="1">
        @if($product->category)
            <span class="badge-category">{{ $product->category->name }}</span>
        @endif
        <h1 class="text-3xl font-semibold store-text mt-2">{{ $product->name }}</h1>
        @if($shop->showsPrices())
            <div class="mt-4 flex items-baseline gap-3">
                <p class="text-3xl font-semibold text-shop-primary" x-text="displayPriceFormatted"></p>
                @if($product->compare_price && $product->compare_price > $product->price)
                    <p class="text-lg store-text-muted line-through">@npr($product->compare_price)</p>
                    <span class="badge-sale">Save @npr($product->compare_price - $product->price)</span>
                @endif
            </div>
        @else
            <p class="mt-4 text-lg font-medium store-text-muted">Price on request — contact us for a quote.</p>
        @endif

        <p class="mt-2 text-sm font-medium"
           :class="inStock ? 'stock-in' : (hasVariants && !selectedVariantId ? 'store-text-muted' : 'stock-out')"
           x-text="stockMessage"></p>

        @if($hasVariants)
            <div class="mt-6">
                <label class="block text-sm font-medium store-text mb-2">Option <span class="stock-out">*</span></label>
                <div class="flex flex-wrap gap-2">
                    @foreach($product->variants as $variant)
                        <button type="button"
                                @click="selectedVariantId = '{{ $variant->id }}'"
                                class="variant-btn-glow px-4 py-2 rounded-lg border text-sm font-medium"
                                :class="String(selectedVariantId) === '{{ $variant->id }}'
                                    ? 'is-active border-[var(--shop-primary)] bg-[var(--shop-primary)]/10 text-[var(--shop-primary)]'
                                    : ({{ $variant->stock_quantity > 0 ? 'true' : 'false' }}
                                        ? 'store-border-subtle store-text hover:border-[var(--shop-primary)]'
                                        : 'store-border-subtle store-text-muted opacity-60 cursor-not-allowed')"
                                @if($variant->stock_quantity < 1) disabled @endif>
                            {{ $variant->name }} — @npr($variant->effectivePrice())
                            @if($variant->stock_quantity < 1)
                                <span class="text-xs">(sold out)</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-6 store-prose max-w-none">{!! nl2br(e($product->description)) !!}</div>

        @if($shop->checkoutEnabled())
            <form action="{{ route('cart.store') }}" method="POST"
                  class="mt-8 flex flex-wrap gap-4 items-end"
                  hx-post="{{ route('cart.store') }}"
                  hx-swap="none"
                  data-cart-inline="true"
                  @submit="if (!canAddToCart) { $event.preventDefault(); }">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if($hasVariants)
                    <input type="hidden" name="variant_id" x-bind:value="selectedVariantId">
                @endif
                <div>
                    <label class="block text-sm font-medium store-text">Quantity</label>
                    <input type="number" name="quantity" value="1" min="1"
                           class="input-field w-24"
                           :max="availableStock > 0 ? availableStock : 1"
                           :disabled="!canAddToCart">
                </div>
                <button type="submit" class="btn-primary add-btn px-8 py-2.5 rounded-lg font-medium"
                        :disabled="!canAddToCart">
                    Add to cart
                </button>
                <a href="{{ route('cart.index') }}" class="px-6 py-2.5 rounded-lg border store-border-subtle store-text font-medium hover:border-[var(--shop-primary)]">
                    View cart
                </a>
            </form>
        @else
            <x-shop.product-inquiry :product="$product" class="mt-8" />
        @endif
    </div>
</div>
@endsection

@extends('store.layout')

@push('structured-data')
@php
    $organization = array_merge(
        [
            '@type' => 'Organization',
            'name' => $shop->name,
            'url' => url('/'),
        ],
        $shop->logoUrl() ? ['logo' => $shop->logoUrl()] : [],
    );
    $sameAs = $shop->socialSameAsUrls();
    if ($sameAs !== []) {
        $organization['sameAs'] = $sameAs;
    }
    $homeStructuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $organization,
            [
                '@type' => 'WebSite',
                'name' => $shop->name,
                'url' => url('/'),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">
{!! json_encode($homeStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}
</script>
@endpush

@push('overlays')
@include('components.shop.popup-ad')
@endpush

@section('content')
@if(($heroSlides ?? collect())->isNotEmpty())
    <x-shop.hero-carousel :slides="$heroSlides" :shop="$shop" />
@else
    <x-shop.brand-hero :shop="$shop" />
@endif

<x-shop.home-services :shop="$shop" />

<x-shop.deals-ticker :shop="$shop" />

@if(isset($navCategories) && $navCategories->isNotEmpty())
<section class="mb-12" data-reveal>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Shop by category</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">View all</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach($navCategories as $category)
            <a href="{{ route('products.index', ['category' => $category->slug]) }}"
               data-reveal
               data-reveal-stagger="{{ $loop->index }}"
               class="group card overflow-hidden transition duration-300 hover:-translate-y-0.5 hover:shadow-lg">
                <div class="relative aspect-square overflow-hidden" style="background-color: var(--shop-surface-muted);">
                    @if($category->imageUrl())
                        <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" loading="lazy">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[var(--shop-primary)]/10 to-[var(--shop-accent)]/20">
                            <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="h-12 w-12 opacity-40">
                        </div>
                    @endif
                </div>
                <p class="p-3 text-center font-semibold store-text text-sm group-hover:text-shop-primary">{{ $category->name }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

@if($featured->isNotEmpty())
<section class="mb-12" data-reveal>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Featured picks</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">See all</a>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($featured as $product)
            <x-product-card :product="$product" :reveal-stagger="$loop->index" />
        @endforeach
    </div>
</section>
@endif

@if($saleProducts->isNotEmpty())
@php
    $maxSaleDiscount = $saleProducts->map(fn ($product) => $product->discountPercentage())->filter()->max();
@endphp
<x-shop.sale-spotlight :shop="$shop" :max-discount="$maxSaleDiscount" />

<section class="mb-12" data-reveal>
    <div class="mb-6">
        <h2 class="section-title">Special offers</h2>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($saleProducts as $product)
            <x-product-card :product="$product" :reveal-stagger="$loop->index" />
        @endforeach
    </div>
</section>
@endif

<section data-reveal>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">New arrivals</h2>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($latest as $product)
            <x-product-card :product="$product" :reveal-stagger="$loop->index" />
        @endforeach
    </div>
</section>
@endsection

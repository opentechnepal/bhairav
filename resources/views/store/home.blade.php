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

<x-shop.home-assurance :shop="$shop" />

<x-shop.deals-ticker :shop="$shop" />

@if(isset($navCategories) && $navCategories->isNotEmpty())
<section id="categories" class="mb-12" data-reveal>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Shop by pet</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">View all</a>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($navCategories as $category)
            <div class="card category-tile overflow-hidden" data-reveal data-reveal-stagger="{{ $loop->index }}">
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group block">
                    <div class="relative flex h-28 items-center justify-center overflow-hidden" style="background-color: var(--shop-surface-muted);">
                        @if($category->imageUrl())
                            <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="category-crest h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" loading="lazy">
                        @else
                            <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="category-crest h-16 w-16 opacity-[0.08]">
                        @endif
                        <span class="absolute bottom-3 left-4 text-lg font-semibold store-text group-hover:text-shop-primary" style="font-family: var(--shop-font-display)">
                            {{ $category->name }}
                        </span>
                    </div>
                </a>
                @if($category->children->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5 p-3">
                        @foreach($category->children as $child)
                            <a href="{{ route('products.index', ['category' => $child->slug]) }}"
                               class="rounded-md border px-2 py-1 text-[11px] store-text-muted transition hover:text-shop-primary"
                               style="border-color: var(--shop-border);">
                                {{ $child->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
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

<div class="mt-12">
    <x-shop.home-brands />
</div>

<div class="mt-4">
    <x-shop.home-faq :shop="$shop" />
</div>
@endsection

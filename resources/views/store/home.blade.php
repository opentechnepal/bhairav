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

<x-shop.deals-ticker :shop="$shop" />

@if(isset($navCategories) && $navCategories->isNotEmpty())
<x-shop.paw-divider />
<section id="categories" class="mb-12">
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Shop by pet</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">View all</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" role="list" aria-label="{{ __('Shop by pet') }}">
        @foreach($navCategories->take(4) as $category)
            @php
                $catNameLower = strtolower($category->name);
                $bentoMeta = match (true) {
                    str_contains($catNameLower, 'dog') => ['pet' => 'dog', 'tone' => '0', 'subtitle' => 'Food, chews, collars & beds'],
                    str_contains($catNameLower, 'cat') => ['pet' => 'cat', 'tone' => '1', 'subtitle' => 'Kibble, litter, scratchers & toys'],
                    str_contains($catNameLower, 'bird'), str_contains($catNameLower, 'small') => ['pet' => 'bird', 'tone' => '2', 'subtitle' => 'Cages, seed mixes & hideouts'],
                    str_contains($catNameLower, 'fish'), str_contains($catNameLower, 'aquarium') => ['pet' => 'fish', 'tone' => '3', 'subtitle' => 'Starter tanks, filters & plants'],
                    default => match ($loop->index % 4) {
                        0 => ['pet' => 'dog', 'tone' => '0', 'subtitle' => 'Food, chews, collars & beds'],
                        1 => ['pet' => 'cat', 'tone' => '1', 'subtitle' => 'Kibble, litter, scratchers & toys'],
                        2 => ['pet' => 'bird', 'tone' => '2', 'subtitle' => 'Cages, seed mixes & hideouts'],
                        default => ['pet' => 'fish', 'tone' => '3', 'subtitle' => 'Starter tanks, filters & plants'],
                    },
                };
            @endphp
            <div role="listitem">
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="pet-bento-card pet-bento-card--{{ $bentoMeta['tone'] }} group">
                    <span class="pet-bento-badge" aria-hidden="true">
                        <span class="fun-pet fun-pet-{{ $bentoMeta['pet'] }}"></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="pet-bento-title">{{ $category->name }}</h3>
                        <p class="pet-bento-subtitle">{{ __($bentoMeta['subtitle']) }}</p>
                        <span class="pet-bento-link">
                            <span>{{ __('Explore') }}</span>
                            <span class="pet-bento-arrow" aria-hidden="true">&rarr;</span>
                        </span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif

@php
    $featuredRow = $featured->take(4);
    $shownProductIds = $featuredRow->pluck('id')->all();

    $saleRow = $saleProducts->reject(fn ($p) => in_array($p->id, $shownProductIds, true))->take(4);
    if ($saleRow->count() < 4) {
        $saleRow = $saleRow->merge(
            $saleProducts->whereNotIn('id', $saleRow->pluck('id')->all())->take(4 - $saleRow->count())
        );
    }
    $shownProductIds = array_merge($shownProductIds, $saleRow->pluck('id')->all());

    $latestRow = $latest->reject(fn ($p) => in_array($p->id, $shownProductIds, true))->take(4);
    if ($latestRow->count() < 4) {
        $latestRow = $latestRow->merge(
            $latest->whereNotIn('id', $latestRow->pluck('id')->all())->take(4 - $latestRow->count())
        );
    }
@endphp

@if($featuredRow->isNotEmpty())
<x-shop.paw-divider />
<section class="mb-12">
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Featured picks</h2>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">See all</a>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($featuredRow as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
</section>
@endif

@if($saleRow->isNotEmpty())
@php
    $maxSaleDiscount = $saleProducts->map(fn ($product) => $product->discountPercentage())->filter()->max();
@endphp
<x-shop.sale-spotlight :shop="$shop" :max-discount="$maxSaleDiscount" />

<x-shop.paw-divider />
<section class="mb-12">
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Special offers</h2>
        <a href="{{ route('products.index', ['on_sale' => 1]) }}" class="text-sm font-medium text-shop-primary hover:underline">View all deals</a>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($saleRow as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
</section>
@endif

<x-shop.paw-divider />
<section>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">New arrivals</h2>
        <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="text-sm font-medium text-shop-primary hover:underline">See all new</a>
    </div>
    <div class="product-grid-home grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
        @foreach($latestRow as $product)
            <x-product-card :product="$product" />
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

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
<x-shop.paw-divider />
<section id="categories" class="mb-12" data-reveal>
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">Shop by pet</h2>
        <div class="flex items-center gap-4">
            <a href="{{ route('products.index') }}" class="text-sm font-medium text-shop-primary hover:underline">View all</a>
            <div class="hidden items-center gap-1.5 sm:flex lg:hidden" aria-hidden="false">
                <button type="button" class="cat-nav-btn" data-cat-scroll="-1" aria-label="Scroll categories left">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                </button>
                <button type="button" class="cat-nav-btn" data-cat-scroll="1" aria-label="Scroll categories right">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </button>
            </div>
        </div>
    </div>
    <div class="category-carousel scrollbar-hide" role="list" aria-label="{{ __('Shop by pet') }}" tabindex="0">
        @foreach($navCategories as $category)
            <div class="category-carousel-item snap-start" role="listitem" data-reveal data-reveal-stagger="{{ $loop->index }}">
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group block text-center">
                    <div class="category-circle">
                        @if($category->imageUrl())
                            <img src="{{ $category->imageUrl() }}" alt="" class="category-circle-image" loading="lazy">
                        @else
                            @php
                                $circlePet = match (true) {
                                    str_contains(strtolower($category->name), 'dog') => 'dog',
                                    str_contains(strtolower($category->name), 'cat') => 'cat',
                                    str_contains(strtolower($category->name), 'bird'), str_contains(strtolower($category->name), 'small') => 'bird',
                                    str_contains(strtolower($category->name), 'fish'), str_contains(strtolower($category->name), 'aquarium') => 'fish',
                                    default => 'paw',
                                };
                            @endphp
                            <span class="fun-pet fun-pet-{{ $circlePet }}" aria-hidden="true"></span>
                        @endif
                    </div>
                    <p class="category-circle-title">{{ $category->name }}</p>
                </a>
            </div>
        @endforeach

        <div class="category-carousel-item snap-start" role="listitem" data-reveal data-reveal-stagger="{{ $navCategories->count() }}">
            <a href="{{ route('products.index') }}" class="group block text-center">
                <div class="category-circle category-circle--all">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/>
                    </svg>
                </div>
                <p class="category-circle-title">{{ __('Shop all') }}</p>
            </a>
        </div>
    </div>
</section>
@endif

@if($featured->isNotEmpty())
<x-shop.paw-divider />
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

<x-shop.paw-divider />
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

<x-shop.paw-divider />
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

@once
    @push('scripts')
    <script>
        document.querySelectorAll('[data-cat-scroll]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const carousel = document.querySelector('.category-carousel');

                if (! carousel) {
                    return;
                }

                const item = carousel.querySelector('.category-carousel-item');
                const step = item ? item.getBoundingClientRect().width + 14 : 220;

                carousel.scrollBy({ left: step * Number(btn.dataset.catScroll), behavior: 'smooth' });
            });
        });
    </script>
    @endpush
@endonce

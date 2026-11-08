@extends('store.layout')

@push('overlays')
@include('components.shop.popup-ad')
@endpush

@push('head')
@php
    $organization = array_merge(
        ['@type' => 'Organization', 'name' => $settings->name(), 'url' => url('/')],
        $settings->logoUrl() ? ['logo' => $settings->logoUrl()] : [],
    );
    $sameAs = $shop->socialSameAsUrls();
    if ($sameAs !== []) {
        $organization['sameAs'] = $sameAs;
    }
    $homeStructuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $organization,
            ['@type' => 'WebSite', 'name' => $settings->name(), 'url' => url('/')],
        ],
    ];
@endphp
<script type="application/ld+json">
{!! json_encode($homeStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}
</script>
@endpush

@section('content')
<section class="relative overflow-hidden bg-[var(--color-primary)] text-white">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(255,255,255,0.12),transparent_50%)]" aria-hidden="true"></div>
    <div class="relative mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8 lg:py-32">
        <div class="max-w-2xl animate-fade-in-up">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">Welcome</p>
            <h1 class="mt-4 font-display text-4xl leading-tight tracking-tight sm:text-5xl lg:text-6xl">{{ $settings->heroHeadline() }}</h1>
            @if($settings->heroSubline())
                <p class="mt-5 text-lg leading-relaxed text-white/80 sm:text-xl">{{ $settings->heroSubline() }}</p>
            @endif
            <div class="mt-8">
                <a href="{{ route('products.index') }}" class="btn-primary inline-flex h-12 rounded-xl px-8 text-base bg-white text-[var(--color-primary)] hover:bg-stone-50">
                    {{ $settings->heroCtaLabel() }}
                </a>
            </div>
        </div>
    </div>
</section>

@if(isset($navCategories) && $navCategories->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    <div class="mb-8 flex items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[var(--color-accent)]">Browse</p>
            <h2 class="mt-2 font-display text-3xl text-stone-900">Featured categories</h2>
        </div>
        <a href="{{ route('products.index') }}" class="hidden text-sm font-medium text-stone-600 transition-colors hover:text-[var(--color-primary)] sm:inline">View all</a>
    </div>
    <div class="-mx-4 flex gap-4 overflow-x-auto px-4 pb-2 scrollbar-hide sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-6">
        @foreach($navCategories as $category)
            <a href="{{ route('products.index', ['category' => $category->slug]) }}"
               class="group w-36 shrink-0 sm:w-auto">
                <div class="aspect-square overflow-hidden rounded-2xl bg-stone-100 ring-1 ring-stone-100 transition-all duration-300 group-hover:ring-[var(--color-primary)]/30">
                    @if($category->imageUrl())
                        <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" loading="lazy">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-stone-100 to-stone-200 font-display text-2xl text-stone-400">
                            {{ strtoupper(substr($category->name, 0, 1)) }}
                        </div>
                    @endif
                </div>
                <p class="mt-3 text-center text-sm font-medium text-stone-800 transition-colors group-hover:text-[var(--color-primary)]">{{ $category->name }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

@if($featured->isNotEmpty())
<section class="bg-white py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[var(--color-accent)]">Curated</p>
                <h2 class="mt-2 font-display text-3xl text-stone-900">Featured products</h2>
            </div>
            <a href="{{ route('products.index') }}" class="text-sm font-medium text-stone-600 transition-colors hover:text-[var(--color-primary)]">Shop all</a>
        </div>
        <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @foreach($featured as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="mb-10 text-center">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[var(--color-accent)]">Why us</p>
        <h2 class="mt-2 font-display text-3xl text-stone-900">Built for better shopping</h2>
    </div>
    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($settings->valueProps() as $prop)
            <div class="text-center animate-fade-in-up">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-primary)]/5 text-[var(--color-primary)]">
                    @include('partials.value-prop-icon', ['icon' => $prop['icon'] ?? 'star'])
                </div>
                <h3 class="font-display text-xl text-stone-900">{{ $prop['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-stone-500">{{ $prop['text'] }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="border-t border-stone-200 bg-stone-100/60 py-16">
    <div class="mx-auto max-w-xl px-4 text-center sm:px-6">
        <h2 class="font-display text-3xl text-stone-900">{{ $settings->newsletterHeading() }}</h2>
        <p class="mt-3 text-sm text-stone-500">{{ $settings->newsletterSubline() }}</p>
        <form class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-start"
              action="{{ route('newsletter.subscribe') }}"
              method="POST"
              hx-post="{{ route('newsletter.subscribe') }}"
              hx-swap="none">
            @csrf
            <label for="newsletter-email" class="sr-only">Email address</label>
            <input id="newsletter-email"
                   type="email"
                   name="email"
                   required
                   placeholder="you@example.com"
                   class="field-input flex-1"
                   autocomplete="email">
            <x-button type="submit" variant="primary" size="lg" class="shrink-0 sm:px-8">Subscribe</x-button>
        </form>
    </div>
</section>
@endsection

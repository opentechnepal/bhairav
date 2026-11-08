@props([
    'compact' => false,
])

@php
    $shopName = $authShop?->name ?? config('app.name', 'Bhairav Pet Products');
    $shopTagline = $authShop?->tagline ?? 'Pet supplies, vet care, and boarding — Kathmandu, Nepal';
@endphp

<a href="{{ route('home') }}" class="inline-flex flex-col items-center group {{ $compact ? '' : 'lg:items-start' }}">
    <img
        src="{{ asset('images/bhairav-logo.svg') }}"
        alt="{{ $shopName }}"
        class="{{ $compact ? 'h-16 w-auto' : 'h-20 sm:h-24 w-auto' }} object-contain"
        width="240"
        height="96"
    />
    @unless($compact)
        <span class="mt-4 text-xl sm:text-2xl font-bold store-text group-hover:text-shop-primary transition">{{ $shopName }}</span>
    @endunless
    <span class="{{ $compact ? 'mt-2 text-center' : 'mt-2 lg:text-left text-center' }} text-sm store-text-muted max-w-xs">
        {{ $shopTagline }}
    </span>
</a>

@props([
    'compact' => false,
])

@php
    $authShop = $authShop ?? $shop ?? app(\App\Support\ShopResolver::class)->resolveDefault();
    $shopName = $authShop?->name ?? config('app.name', 'Bhairav Pet Products');
    $shopTagline = $authShop?->tagline ?? 'Pet supplies & care from Banepa, Kavre — delivered across Kathmandu Valley & Nepal';
    $brandWords = preg_split('/\s+/', trim((string) $shopName), 2) ?: [$shopName];
@endphp

<a href="{{ route('home') }}" class="inline-flex flex-col items-center group {{ $compact ? '' : 'lg:items-start' }}">
    <div class="inline-flex items-center gap-3">
        <img
            src="{{ $authShop?->logoUrl() ?? asset('images/bhairav-mark.svg?v=2') }}"
            alt="{{ $shopName }}"
            class="{{ $compact ? 'h-11 w-11' : 'h-14 w-14' }} object-contain shrink-0"
            width="{{ $compact ? 44 : 56 }}"
            height="{{ $compact ? 44 : 56 }}"
        />
        <div class="leading-none text-left">
            <span class="block {{ $compact ? 'text-xl' : 'text-2xl sm:text-3xl' }} font-semibold uppercase tracking-[0.02em] store-text group-hover:text-shop-primary transition" style="font-family: var(--shop-font-display)">{{ $brandWords[0] }}</span>
            @if(! empty($brandWords[1]))
                <span class="block mt-1 text-[10px] uppercase tracking-[0.3em] store-text-muted">{{ $brandWords[1] }}</span>
            @endif
        </div>
    </div>
    <span class="{{ $compact ? 'mt-2.5 text-center' : 'mt-3 lg:text-left text-center' }} text-sm store-text-muted max-w-xs">
        {{ $shopTagline }}
    </span>
</a>

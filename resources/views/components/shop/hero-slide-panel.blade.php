@props([
    'eyebrow' => null,
    'headline',
    'subtitle' => null,
    'imageUrl' => null,
    'deferImage' => false,
    'ctaLabel' => 'Shop all products',
    'ctaHref',
    'secondaryCtaLabel' => null,
    'secondaryCtaHref' => null,
    'shop',
    'index' => 0,
    'total' => null,
])

@php
    $counter = $total
        ? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT).' / '.str_pad((string) $total, 2, '0', STR_PAD_LEFT)
        : null;
@endphp

<div class="hero-slide__grid relative overflow-hidden">
    {{-- Full-bleed animal image; copy sits on top with a scrim for contrast. --}}
    <div class="hero-slide-media absolute inset-0 overflow-hidden" aria-hidden="true">
        @if($imageUrl)
            <div class="hero-image-reveal absolute inset-0">
                @if($deferImage)
                    <img data-src="{{ $imageUrl }}" alt="" class="hero-slide-image h-full w-full object-cover" decoding="async">
                @else
                    <img src="{{ $imageUrl }}" alt="" class="hero-slide-image h-full w-full object-cover" loading="eager" fetchpriority="high" decoding="async">
                @endif
            </div>
        @else
            <div class="hero-slide-media--fallback flex h-full w-full items-center justify-center">
                <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" class="w-2/5 opacity-[0.08]">
            </div>
        @endif
        <div class="hero-slide-scrim absolute inset-0"></div>
    </div>

    <div class="relative z-10 flex min-h-[380px] flex-col justify-center p-7 sm:min-h-[420px] md:min-h-[460px] md:px-16 md:py-12 lg:px-20 lg:py-16" data-hero-content>
        <span class="hero-float fun-pet fun-pet-paw hero-float--a" aria-hidden="true"></span>
        <span class="hero-float fun-pet fun-pet-bone hero-float--b" aria-hidden="true"></span>

        <div class="flex items-center justify-between gap-4">
            @if($eyebrow)
                <p class="hero-eyebrow text-[11px] font-semibold uppercase tracking-[0.12em]">{{ $eyebrow }}</p>
            @endif
            @if($counter)
                <span class="hero-counter" aria-hidden="true">{{ $counter }}</span>
            @endif
        </div>

        <h1 class="hero-copy mt-3 max-w-xl text-4xl font-semibold leading-[1.05] text-white md:text-5xl">
            <span class="hero-line"><span>{{ $headline }}</span></span>
        </h1>

        @if($subtitle)
            <p class="hero-copy hero-subtitle mt-4 max-w-md text-base leading-relaxed text-white/85 md:text-lg">{{ $subtitle }}</p>
        @endif

        <div class="mt-7 flex flex-wrap items-center gap-3">
            <a href="{{ $ctaHref }}" class="btn-primary px-6 py-3 rounded-[10px] text-sm font-semibold">{{ $ctaLabel }}</a>
            @if($secondaryCtaLabel && $secondaryCtaHref)
                <a href="{{ $secondaryCtaHref }}" class="hero-btn-ghost px-6 py-3 rounded-[10px] text-sm font-semibold">{{ $secondaryCtaLabel }}</a>
            @endif
        </div>

        <div class="hero-perks mt-6 hidden flex-wrap gap-2 sm:flex">
            <span class="hero-perk">{{ __('Cash on delivery') }}</span>
            <span class="hero-perk">{{ __('eSewa & Khalti') }}</span>
            <span class="hero-perk">{{ __('Valley delivery 1–2 days') }}</span>
        </div>
    </div>
</div>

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
])

<div class="grid md:grid-cols-2 gap-0">
    <div class="p-8 md:p-12 flex flex-col justify-center" data-hero-content>
        @if($eyebrow)
            <p class="text-[11px] font-semibold text-shop-primary uppercase tracking-[0.12em]">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-3xl md:text-4xl font-semibold store-text leading-tight">
            <span class="hero-line"><span>{{ $headline }}</span></span>
        </h1>
        @if($subtitle)
            <p class="mt-4 text-lg store-text-muted">{{ $subtitle }}</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ $ctaHref }}" class="btn-primary px-6 py-2.5 rounded-[10px] font-medium">{{ $ctaLabel }}</a>
            @if($secondaryCtaLabel && $secondaryCtaHref)
                <a href="{{ $secondaryCtaHref }}" class="btn-secondary px-6 py-2.5 rounded-[10px] font-medium">{{ $secondaryCtaLabel }}</a>
            @endif
        </div>
    </div>
    <div class="relative min-h-[200px] md:min-h-0 flex items-center justify-center overflow-hidden p-8"
         style="background-color: var(--shop-surface-muted)">
        @if($imageUrl)
            @if($deferImage)
                <img data-src="{{ $imageUrl }}" alt="" class="hero-slide-image w-full h-full max-h-80 object-cover rounded-lg" decoding="async">
            @else
                <img src="{{ $imageUrl }}" alt="" class="hero-slide-image w-full h-full max-h-80 object-cover rounded-lg" loading="eager" fetchpriority="high" decoding="async">
            @endif
        @else
            <div class="relative flex h-full w-full items-center justify-center">
                <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="w-2/5 opacity-[0.08]">
            </div>
        @endif
    </div>
</div>

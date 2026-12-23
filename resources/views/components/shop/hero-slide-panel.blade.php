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

<div @class([
    'hero-slide-panel hero-slide__grid relative grid grid-cols-1 lg:grid-cols-12 items-center gap-6 lg:gap-10 p-6 sm:p-8 lg:p-12',
    'hero-slide-panel--tone-' . (($index ?? 0) % 3),
    'pb-16 sm:pb-20 lg:pb-20' => ($total ?? 1) > 1,
])>
    <div class="relative z-10 min-w-0 flex flex-col justify-center lg:col-span-7" data-hero-content>
        @if($eyebrow)
            <div class="flex items-center gap-3">
                <p class="hero-eyebrow inline-flex items-center rounded-full border border-white/25 bg-[#FFF8F0]/20 px-3.5 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#FFF8F0] backdrop-blur-sm">{{ $eyebrow }}</p>
            </div>
        @endif

        <h1 class="hero-headline mt-3.5 max-w-xl text-3xl font-bold leading-[1.06] tracking-tight text-white sm:text-4xl lg:text-[2.85rem]">
            <span class="hero-line"><span>{{ $headline }}</span></span>
        </h1>

        @if($subtitle)
            <p class="hero-subtitle mt-3.5 max-w-lg text-base leading-relaxed text-[#FFF8F0]/90 md:text-[1.0625rem]">{{ $subtitle }}</p>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="{{ $ctaHref }}" class="hero-btn-primary inline-flex items-center justify-center rounded-full px-6 py-3 text-sm font-extrabold">
                {{ $ctaLabel }}
            </a>
            @if($secondaryCtaLabel && $secondaryCtaHref)
                <a href="{{ $secondaryCtaHref }}" class="hero-btn-secondary inline-flex items-center justify-center rounded-full px-6 py-3 text-sm font-semibold text-white transition duration-150 hover:bg-[#FFF8F0] hover:text-[#2B1A12]">
                    {{ $secondaryCtaLabel }}
                </a>
            @endif
        </div>

        <div class="hero-perks mt-6 flex flex-wrap gap-2">
            <span class="hero-perk bg-[#FFF8F0] text-[#2B1E19] shadow-sm">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#C94A29]" aria-hidden="true"></span>
                {{ __('Cash on delivery') }}
            </span>
            <span class="hero-perk bg-[#FFF8F0] text-[#2B1E19] shadow-sm">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#17A398]" aria-hidden="true"></span>
                {{ __('eSewa & Khalti') }}
            </span>
            <span class="hero-perk bg-[#FFF8F0] text-[#2B1E19] shadow-sm">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#E08A1E]" aria-hidden="true"></span>
                {{ __('Kathmandu Valley 1–2 days') }}
            </span>
        </div>
    </div>

    <div class="relative z-10 min-w-0 lg:col-span-5">
        <span class="hero-float fun-pet fun-pet-paw hero-float--a" aria-hidden="true"></span>
        <span class="hero-float fun-pet fun-pet-bone hero-float--b" aria-hidden="true"></span>

        <div class="hero-photo-frame relative z-10 rounded-[28px] bg-white p-2.5 shadow-[0_20px_44px_-12px_rgba(20,10,8,0.38)]">
            <div class="relative aspect-[4/3] overflow-hidden rounded-[20px] bg-[#FFF5EA] lg:aspect-[5/4]">
                @if($imageUrl)
                    <div class="hero-image-reveal h-full w-full">
                        @if($deferImage)
                            <img data-src="{{ $imageUrl }}" alt="{{ $headline }}" class="hero-slide-image h-full w-full object-cover" decoding="async">
                        @else
                            <img src="{{ $imageUrl }}" alt="{{ $headline }}" class="hero-slide-image h-full w-full object-cover" loading="eager" fetchpriority="high" decoding="async">
                        @endif
                    </div>
                @else
                    <div class="hero-slide-media--fallback relative flex h-full w-full flex-col items-center justify-center gap-4 p-6" aria-hidden="true">
                        <div class="flex items-center justify-center gap-3 sm:gap-4">
                            <span class="fun-tint-1 flex h-16 w-16 items-center justify-center rounded-2xl border border-[#F0DFCD] shadow-sm sm:h-20 sm:w-20">
                                <span class="fun-pet fun-pet-dog !h-10 !w-10"></span>
                            </span>
                            <span class="fun-tint-2 flex h-16 w-16 -translate-y-2 items-center justify-center rounded-2xl border border-[#F0DFCD] shadow-sm sm:h-20 sm:w-20">
                                <span class="fun-pet fun-pet-paw !h-10 !w-10"></span>
                            </span>
                            <span class="fun-tint-4 flex h-16 w-16 items-center justify-center rounded-2xl border border-[#F0DFCD] shadow-sm sm:h-20 sm:w-20">
                                <span class="fun-pet fun-pet-cat !h-10 !w-10"></span>
                            </span>
                        </div>
                        <p class="text-xs font-semibold tracking-wide text-[#5C4338]">{{ $shop->name }}</p>
                    </div>
                @endif

                <div class="hero-photo-badge absolute bottom-3 left-3 z-20 inline-flex items-center gap-1.5 rounded-full bg-[#FFF8F0]/95 px-3.5 py-1.5 text-xs font-bold text-[#2B1E19] shadow-[0_8px_20px_-4px_rgba(24,10,6,0.35)] ring-1 ring-black/5 backdrop-blur-sm">
                    <span class="text-[#E08A1E]" aria-hidden="true">★</span>
                    <span>{{ __('Trusted in Nepal') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

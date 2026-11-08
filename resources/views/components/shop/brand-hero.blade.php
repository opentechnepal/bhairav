@props(['shop'])

@php
    $heroImage = $shop->heroImageUrl();
@endphp

<section class="relative mb-8 overflow-hidden rounded-2xl border shadow-sm"
         style="border-color: var(--shop-border); background: linear-gradient(135deg, var(--shop-surface) 0%, var(--shop-surface-muted) 100%);">
    <div class="grid md:grid-cols-2">
        <div class="relative z-10 flex flex-col justify-center p-8 md:p-12">
            <p class="text-xs font-semibold uppercase tracking-[0.24em]" style="color: var(--shop-primary)">
                Banepa · Kavre · Nepal
            </p>
            <h1 class="mt-3 text-4xl leading-[1.05] md:text-5xl" style="font-family: var(--shop-font-display); color: var(--shop-text)">
                Everything your pet needs.<br>
                <span style="color: var(--shop-primary)">Under one roof.</span>
            </h1>
            <p class="mt-4 max-w-md text-base md:text-lg" style="color: var(--shop-text-muted)">
                Food, supplies and everyday care for dogs, cats and small companions — plus a vet clinic,
                boarding and training, right here in Banepa.
            </p>
            <div class="mt-7 flex flex-wrap items-center gap-4">
                <a href="{{ route('products.index') }}"
                   class="btn-primary inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-semibold">
                    Shop pet supplies
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/>
                    </svg>
                </a>
                <a href="#care" class="inline-flex items-center gap-2 text-sm font-semibold underline decoration-2 underline-offset-4"
                   style="color: var(--shop-text); text-decoration-color: var(--shop-accent)">
                    Explore pet care
                </a>
            </div>
        </div>

        <div class="relative min-h-[260px] overflow-hidden md:min-h-full"
             style="background: linear-gradient(150deg, var(--shop-secondary) 0%, #0f0c0d 100%); clip-path: polygon(7% 0, 100% 0, 100% 100%, 0 100%);">
            <img src="{{ asset('images/bhairav-mark.svg') }}"
                 alt=""
                 aria-hidden="true"
                 class="pointer-events-none absolute -right-6 top-1/2 h-[320px] w-[320px] -translate-y-1/2 opacity-20"
                 loading="lazy">
            @if($heroImage)
                <img src="{{ $heroImage }}" alt="{{ $shop->name }}"
                     class="relative z-10 h-full min-h-[260px] w-full object-cover opacity-90">
            @else
                <div class="relative z-10 flex h-full min-h-[260px] flex-col items-center justify-center gap-4 p-8 text-center">
                    <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="h-20 w-20 object-contain">
                    {{-- TODO(client): replace this colour block with real pet photography (warm light, 4:3). --}}
                    <p class="max-w-[16rem] text-sm leading-relaxed text-white/70">
                        Real pet photography goes here — warm light, 4:3, our own shop and clinic.
                    </p>
                </div>
            @endif
        </div>
    </div>
</section>

@props(['shop'])

@php
    $heroImage = $shop->heroImageUrl();
@endphp

<section class="relative mb-8 overflow-hidden rounded-xl border"
         style="border-color: var(--shop-border); background: var(--shop-surface);">
    <div class="grid md:grid-cols-2">
        <div class="relative z-10 flex flex-col justify-center p-8 md:p-12" data-hero-content>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--shop-text-muted)">
                Banepa · Kavre · Nepal
            </p>
            <h1 class="mt-3 text-4xl leading-[1.05] md:text-5xl" style="font-family: var(--shop-font-display); color: var(--shop-text)">
                <span class="hero-line"><span>Everything your pet needs.</span></span>
                <span class="hero-line"><span style="color: var(--shop-primary)">Under one roof.</span></span>
            </h1>
            <p class="mt-4 max-w-md text-base md:text-lg" style="color: var(--shop-text-muted)">
                Dog and cat food, treats, toys, collars, beds, grooming and aquarium supplies —
                delivered from our shop in Banepa to your door.
            </p>
            <div class="mt-7 flex flex-wrap items-center gap-4">
                <a href="{{ route('products.index') }}"
                   class="btn-primary inline-flex items-center gap-2 rounded-[10px] px-6 py-3 text-sm font-semibold">
                    Shop pet supplies
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/>
                    </svg>
                </a>
                <a href="#categories" class="inline-flex items-center gap-2 text-sm font-semibold underline decoration-2 underline-offset-4"
                   style="color: var(--shop-text); text-decoration-color: var(--shop-accent)">
                    Shop by pet
                </a>
            </div>
        </div>

        @if($heroImage)
            <div class="relative min-h-[260px] overflow-hidden md:min-h-full"
                 style="background: var(--shop-secondary); clip-path: polygon(7% 0, 100% 0, 100% 100%, 0 100%);">
                <img src="{{ asset('images/bhairav-mark.svg') }}"
                     alt=""
                     aria-hidden="true"
                     data-parallax-crest
                     class="pointer-events-none absolute -right-6 top-1/2 h-[320px] w-[320px] -translate-y-1/2 opacity-[0.08]"
                     loading="lazy">
                <img src="{{ $heroImage }}" alt="{{ $shop->name }}"
                     class="relative z-10 h-full min-h-[260px] w-full object-cover opacity-90">
            </div>
        @else
            @php
                $showcaseHighlights = [
                    [
                        'mask' => 'fun-pet-dog',
                        'accent' => '--fun-teal',
                        'title' => 'Dog & Cat Food',
                        'subtitle' => 'Genuine sealed nutrition',
                    ],
                    [
                        'mask' => 'fun-pet-cat',
                        'accent' => '--fun-mango',
                        'title' => 'Vet-Trusted Care',
                        'subtitle' => 'Treats, grooming & health',
                    ],
                    [
                        'mask' => 'fun-pet-bird',
                        'accent' => '--fun-sky',
                        'title' => 'Valley Delivery & COD',
                        'subtitle' => 'Banepa & Kathmandu 1–2d',
                    ],
                    [
                        'mask' => 'fun-pet-fish',
                        'accent' => '--fun-pink',
                        'title' => 'eSewa & Khalti',
                        'subtitle' => 'Easy NPR checkout',
                    ],
                ];
            @endphp
            <div class="relative flex items-center justify-center overflow-hidden border-t p-6 sm:p-8 md:border-l md:border-t-0"
                 style="border-color: var(--shop-border); background: color-mix(in srgb, var(--fun-mango) 10%, var(--shop-surface-muted));">
                <img src="{{ asset('images/bhairav-mark.svg') }}"
                     alt=""
                     aria-hidden="true"
                     data-parallax-crest
                     class="pointer-events-none absolute -bottom-8 -right-8 h-52 w-52 opacity-[0.06]"
                     loading="lazy">

                <div class="relative z-10 w-full min-w-0 max-w-md space-y-4">
                    <div class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3"
                         style="border-color: var(--shop-border); background: var(--shop-surface);">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border p-1.5"
                                  style="border-color: var(--shop-border); background: var(--shop-surface-muted);">
                                <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="h-full w-full object-contain">
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold store-text" style="font-family: var(--shop-font-display)">
                                    {{ $shop->name }}
                                </p>
                                <p class="truncate text-xs store-text-muted">Banepa · Kathmandu Valley &amp; Nepal</p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold store-text"
                              style="border-color: color-mix(in srgb, var(--shop-primary) 35%, var(--shop-border)); background: color-mix(in srgb, var(--shop-primary) 10%, var(--shop-surface));">
                            <span class="fun-pet fun-pet-paw !h-3.5 !w-3.5" aria-hidden="true"></span>
                            Pet Store
                        </span>
                    </div>

                    <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-3">
                        @foreach($showcaseHighlights as $item)
                            <div class="min-w-0 rounded-2xl border p-3.5 sm:p-4 transition duration-150 hover:-translate-y-0.5"
                                 style="border-color: color-mix(in srgb, var({{ $item['accent'] }}) 35%, var(--shop-border)); background: var(--shop-surface);">
                                <span class="mb-2.5 flex h-10 w-10 items-center justify-center rounded-full"
                                      style="background: color-mix(in srgb, var({{ $item['accent'] }}) 18%, var(--shop-surface));">
                                    <span class="fun-pet {{ $item['mask'] }}" aria-hidden="true"></span>
                                </span>
                                <p class="text-sm font-semibold leading-snug store-text" style="font-family: var(--shop-font-display)">
                                    {{ $item['title'] }}
                                </p>
                                <p class="mt-0.5 text-xs leading-snug store-text-muted">
                                    {{ $item['subtitle'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

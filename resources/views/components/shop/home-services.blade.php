@props(['shop'])

@php
    $careMessage = 'Hi, I would like to ask about pet care at '.$shop->name.'.';
    $careInquiryUrl = $shop->whatsappInquiryUrl($careMessage)
        ?? $shop->inquiryMailtoUrl('Pet care enquiry')
        ?? '#care';

    $services = [
        [
            'title' => 'Vet clinic',
            'copy' => 'Check-ups, vaccinations and everyday treatment by appointment.',
        ],
        [
            'title' => 'Boarding',
            'copy' => 'Safe, clean stays for dogs and cats while you are away.',
        ],
        [
            'title' => 'Training',
            'copy' => 'Puppy basics and behaviour sessions with our trainers.',
        ],
        [
            'title' => 'Puppies',
            'copy' => 'Healthy puppies from trusted homes — enquiry only.',
        ],
    ];

    $steps = ['Enquire', 'Visit or vet', 'Book & pay'];
@endphp

<section id="care" class="mb-12 scroll-mt-24" data-reveal>
    <div class="grid gap-4 md:grid-cols-2">
        {{-- Door one: the shop --}}
        <a href="{{ route('products.index') }}"
           class="group relative overflow-hidden rounded-xl border p-8 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg md:p-10"
           style="border-color: var(--shop-border); background: var(--shop-surface);">
            <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -bottom-8 -right-6 h-44 w-44 opacity-[0.06] transition group-hover:opacity-[0.08]">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--shop-text-muted)">
                Door one
            </p>
            <h2 class="mt-2 text-3xl" style="font-family: var(--shop-font-display); color: var(--shop-text)">
                Pet supplies
            </h2>
            <p class="mt-3 max-w-sm text-sm leading-relaxed" style="color: var(--shop-text-muted)">
                Food, litter, toys and healthcare essentials — picked for Nepali homes and delivered
                across the Kathmandu Valley.
            </p>
            <span class="mt-6 inline-flex items-center gap-2 rounded-[10px] px-5 py-2.5 text-sm font-semibold text-white"
                  style="background: var(--shop-primary)">
                Shop the store
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/>
                </svg>
            </span>
        </a>

        {{-- Door two: the care house --}}
        <div class="relative overflow-hidden rounded-xl border p-8 md:p-10"
             style="border-color: var(--shop-border); background: var(--shop-secondary);">
            <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -bottom-10 -right-8 h-52 w-52 opacity-[0.08]">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-white/50">
                Door two
            </p>
            <h2 class="mt-2 text-3xl text-white" style="font-family: var(--shop-font-display)">
                Pet care
            </h2>
            <p class="mt-3 max-w-sm text-sm leading-relaxed text-white/70">
                A clinic with a shop attached: vet visits, boarding, training and puppy enquiries,
                all under the same roof in Banepa.
            </p>
            <a href="{{ $careInquiryUrl }}"
               @if($careInquiryUrl !== '#care') target="_blank" rel="noopener noreferrer" @endif
               class="mt-6 inline-flex items-center gap-2 rounded-[10px] px-5 py-2.5 text-sm font-semibold transition hover:brightness-95"
               style="background: var(--shop-accent); color: var(--shop-secondary)">
                Enquire about care
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Care services — deliberately not a product grid --}}
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($services as $service)
            <div class="rounded-xl border p-5" style="border-color: var(--shop-border); background: var(--shop-surface-muted)">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full"
                      style="background: color-mix(in srgb, var(--shop-accent) 14%, transparent)">
                    <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="h-6 w-6 object-contain">
                </span>
                <h3 class="mt-3 text-lg" style="font-family: var(--shop-font-display); color: var(--shop-text)">
                    {{ $service['title'] }}
                </h3>
                <p class="mt-1 text-sm leading-relaxed" style="color: var(--shop-text-muted)">
                    {{ $service['copy'] }}
                </p>
                <a href="{{ $careInquiryUrl }}"
                   @if($careInquiryUrl !== '#care') target="_blank" rel="noopener noreferrer" @endif
                   class="mt-3 inline-flex text-[11px] font-semibold uppercase tracking-[0.08em] hover:underline"
                   style="color: var(--shop-primary)">
                    Enquire
                </a>
            </div>
        @endforeach
    </div>

    {{-- How care works --}}
    <div class="mt-4 rounded-xl border px-6 py-4" style="border-color: var(--shop-border-subtle, var(--shop-border))">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--shop-text-muted)">
                How care works
            </p>
            <ol class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm" style="color: var(--shop-text-secondary)">
                @foreach($steps as $step)
                    <li class="inline-flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold text-white"
                              style="background: var(--shop-primary)">{{ $loop->iteration }}</span>
                        {{ $step }}
                    </li>
                    @if(! $loop->last)
                        <li aria-hidden="true" style="color: var(--shop-border)">→</li>
                    @endif
                @endforeach
            </ol>
        </div>
    </div>
</section>

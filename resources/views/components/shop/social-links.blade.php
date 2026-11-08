@php
    $links = $shop->configuredSocialLinks();
@endphp

@if($links !== [])
    <nav class="flex flex-wrap items-center gap-3" aria-label="Social media">
        @foreach($links as $platform => $url)
            @php
                $label = \App\Support\ShopSocialLinks::PLATFORMS[$platform] ?? ucfirst($platform);
            @endphp
            <a href="{{ $url }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="{{ $label }}"
               class="inline-flex size-9 items-center justify-center rounded-full bg-stone-100 text-stone-600 transition hover:bg-[var(--color-primary)] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2">
                @include('components.shop.social-icons.'.$platform)
            </a>
        @endforeach
    </nav>
@endif

@props([
    'icon' => 'search',
    'title' => 'Nothing here yet',
    'description' => null,
])

@php
    $icons = [
        'search' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/>',
        'cart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/>',
        'box' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
    ];
    $iconPath = $icons[$icon] ?? $icons['search'];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-16 text-center animate-fade-in-up']) }}>
    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-stone-100 text-stone-400">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">{!! $iconPath !!}</svg>
    </div>
    <h3 class="font-display text-2xl text-stone-900">{{ $title }}</h3>
    @if($description)
        <p class="mt-2 max-w-md text-sm leading-relaxed text-stone-500">{{ $description }}</p>
    @endif
    @if(trim($slot))
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>

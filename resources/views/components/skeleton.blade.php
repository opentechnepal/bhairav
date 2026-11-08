@props([
    'variant' => 'rect',
])

@php
    $variantClass = match ($variant) {
        'circle' => 'rounded-full',
        'text' => 'rounded h-4',
        default => 'rounded-lg',
    };
@endphp

<div {{ $attributes->merge(['class' => "skeleton-shimmer $variantClass"]) }} aria-hidden="true"></div>

@props([
    'variant' => 'primary',
    'size' => 'md',
    'loading' => false,
    'type' => 'button',
    'disabled' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-secondary',
        'ghost' => 'btn-ghost',
        'danger' => 'btn-danger',
        default => 'btn-primary',
    };
    $sizeClass = match ($size) {
        'sm' => 'h-9 px-3.5 text-sm rounded-[10px] gap-1.5',
        'lg' => 'h-12 px-6 text-base rounded-[10px] gap-2.5',
        default => 'h-10 px-4 text-sm rounded-[10px] gap-2',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => trim("$variantClass $sizeClass")]) }}
    @disabled($loading || $disabled)
    @if($loading) aria-busy="true" @endif
>
    @if($loading)
        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        <span class="sr-only">Loading</span>
    @endif
    {{ $slot }}
</button>

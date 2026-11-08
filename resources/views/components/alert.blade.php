@props([
    'type' => 'info',
    'dismissible' => false,
])

@php
    $styles = match ($type) {
        'success' => 'bg-emerald-50 text-emerald-900 ring-emerald-200',
        'error' => 'bg-red-50 text-red-900 ring-red-200',
        'warning' => 'bg-amber-50 text-amber-900 ring-amber-200',
        default => 'bg-sky-50 text-sky-900 ring-sky-200',
    };
    $alertId = 'alert-'.uniqid();
@endphp

<div
    id="{{ $alertId }}"
    role="alert"
    {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl px-4 py-3 text-sm shadow-sm ring-1 animate-fade-in-up $styles"]) }}
>
    <div class="flex-1">{{ $slot }}</div>
    @if($dismissible)
        <button type="button"
                class="shrink-0 rounded-md p-1 opacity-70 transition hover:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current"
                aria-label="Dismiss"
                onclick="document.getElementById('{{ $alertId }}')?.remove()">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>

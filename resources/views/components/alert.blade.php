@props([
    'type' => 'info',
    'dismissible' => false,
])

@php
    $styles = match ($type) {
        'success' => 'bg-[var(--shop-surface)] text-[var(--shop-text)] ring-[var(--shop-border)] border-l-4 border-l-[#2F7D4F]',
        'error' => 'bg-[var(--shop-surface)] text-[var(--shop-text)] ring-[var(--shop-border)] border-l-4 border-l-[var(--shop-primary)]',
        'warning' => 'bg-[var(--shop-surface)] text-[var(--shop-text)] ring-[var(--shop-border)] border-l-4 border-l-[var(--shop-accent)]',
        default => 'bg-[var(--shop-surface)] text-[var(--shop-text)] ring-[var(--shop-border)] border-l-4 border-l-[var(--shop-border)]',
    };
    $alertId = 'alert-'.uniqid();
@endphp

<div
    id="{{ $alertId }}"
    role="alert"
    {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 $styles"]) }}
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

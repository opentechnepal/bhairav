@props([
    'itemId',
    'quantity',
    'unitPrice',
    'min' => 0,
    'max' => 99,
    'inputName' => 'quantity',
])

<div class="cart-qty-control" data-cart-qty-control>
    <button type="button" class="cart-qty-btn" data-cart-qty-decrease aria-label="Decrease quantity">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
        </svg>
    </button>
    <input
        id="cart-qty-{{ $itemId }}"
        type="number"
        name="{{ $inputName }}"
        value="{{ $quantity }}"
        min="{{ $min }}"
        max="{{ $max }}"
        class="cart-qty-input"
        data-unit-price="{{ $unitPrice }}"
        inputmode="numeric"
        aria-label="Quantity"
    >
    <button type="button" class="cart-qty-btn" data-cart-qty-increase aria-label="Increase quantity">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
    </button>
</div>

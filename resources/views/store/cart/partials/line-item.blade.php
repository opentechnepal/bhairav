@php
    $placeholder = empty($item['image_url']);
    $cartItemName = strtolower($item['product']['name'] ?? '');
    $cartPet = match (true) {
        str_contains($cartItemName, 'dog'), str_contains($cartItemName, 'puppy') => 'dog',
        str_contains($cartItemName, 'cat'), str_contains($cartItemName, 'kitten') => 'cat',
        str_contains($cartItemName, 'bird'), str_contains($cartItemName, 'parrot') => 'bird',
        str_contains($cartItemName, 'fish'), str_contains($cartItemName, 'aquarium') => 'fish',
        default => 'paw',
    };
    $cartTint = ((int) ($item['product']['id'] ?? $item['id']) % 4) + 1;
@endphp
<div id="cart-line-{{ $item['id'] }}" class="card cart-line p-4 sm:p-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <a href="{{ route('products.show', $item['product']['slug']) }}" class="shrink-0 self-start sm:self-center">
            @if($placeholder)
                <span class="flex h-20 w-20 items-center justify-center rounded-xl fun-tint-{{ $cartTint }}" aria-hidden="true">
                    <span class="fun-pet fun-pet-{{ $cartPet }}"></span>
                </span>
            @else
                <img
                    src="{{ $item['image_url'] }}"
                    alt=""
                    class="h-20 w-20 rounded-xl object-cover"
                    style="background-color: var(--shop-surface-muted);"
                    loading="lazy"
                >
            @endif
        </a>

        <div class="min-w-0 flex-1">
            <a href="{{ route('products.show', $item['product']['slug']) }}" class="font-semibold store-text hover:text-shop-primary transition-colors">
                {{ $item['product']['name'] }}
            </a>

            @if($item['variant'])
                <p class="mt-0.5 text-sm store-text-muted">
                    <span class="sr-only">Option:</span>
                    {{ $item['variant']['name'] }}
                </p>
            @endif

            <p class="mt-0.5 text-sm store-text-muted">@npr($item['unit_price']) each</p>
        </div>

        <div class="flex items-center justify-between gap-3 border-t pt-3 sm:justify-end sm:border-0 sm:pt-0" style="border-color: var(--shop-border-subtle);">
            <form
                action="{{ route('cart.items.update', $item['id']) }}"
                method="POST"
                class="shrink-0"
            >
                @csrf
                @method('PATCH')
                <x-shop.cart-qty-control
                    :item-id="$item['id']"
                    :quantity="$item['quantity']"
                    :unit-price="$item['unit_price']"
                />
            </form>

            <p class="cart-line-total w-28 shrink-0 text-right font-semibold tabular-nums store-text" data-cart-line-total>@npr($item['subtotal'])</p>

            <form action="{{ route('cart.items.destroy', $item['id']) }}" method="POST" class="shrink-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="cart-remove-btn p-1.5" aria-label="Remove {{ $item['product']['name'] }} from cart">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                    <span class="sr-only">Remove</span>
                </button>
            </form>
        </div>
    </div>
</div>

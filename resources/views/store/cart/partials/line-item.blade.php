<div id="cart-line-{{ $item['id'] }}" class="card p-4 flex gap-4 items-center">
    @if($item['image_url'])
        <img src="{{ $item['image_url'] }}" alt="" class="w-20 h-20 rounded-xl object-cover" style="background-color: var(--shop-surface-muted);">
    @else
        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl" style="background-color: var(--shop-surface-muted)">
            <img src="{{ asset('images/bhairav-mark.svg') }}" alt="" aria-hidden="true" class="h-8 w-8 opacity-[0.08]">
        </span>
    @endif
    <div class="flex-1 min-w-0">
        <p class="font-semibold store-text">{{ $item['product']['name'] }}</p>
        @if($item['variant'])
            <p class="text-sm store-text-muted">{{ $item['variant']['name'] }}</p>
        @endif
        <p class="text-sm store-text-muted">@npr($item['unit_price']) each</p>
    </div>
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
    <p class="font-semibold w-28 text-right shrink-0 cart-line-total store-text" data-cart-line-total>@npr($item['subtotal'])</p>
    <form action="{{ route('cart.items.destroy', $item['id']) }}" method="POST" class="shrink-0">
        @csrf
        @method('DELETE')
        <button type="submit" class="cart-remove-btn whitespace-nowrap">Remove</button>
    </form>
</div>

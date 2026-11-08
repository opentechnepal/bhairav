<div id="cart-line-{{ $item['id'] }}" class="card p-4 flex gap-4 items-center">
    <img src="{{ $item['image_url'] }}" alt="" class="w-20 h-20 rounded-xl object-cover" style="background-color: var(--shop-surface-muted);">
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
        <button type="submit" class="text-red-500 hover:text-red-400 text-sm whitespace-nowrap transition">Remove</button>
    </form>
</div>

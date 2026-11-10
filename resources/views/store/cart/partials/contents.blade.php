<div id="cart-contents" class="space-y-4">
    @foreach($cart->items as $item)
        <div class="card p-4 flex gap-4 items-center">
            <div class="flex-1">
                <p class="font-semibold">{{ $item->product->name }}</p>
                @if($item->variant)
                    <p class="text-sm store-text-secondary">{{ $item->variant->name }}</p>
                @endif
                <p class="text-sm store-text-muted">@npr($item->unit_price) each</p>
            </div>
            <form action="{{ route('cart.update', $item) }}" method="POST" class="flex items-center gap-2"
                  hx-post="{{ route('cart.update', $item) }}" hx-target="#cart-contents" hx-swap="outerHTML">
                @csrf @method('PATCH')
                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99"
                       class="w-16 rounded border-[var(--shop-border)] text-sm" onchange="htmx.trigger(this.form, 'submit')">
            </form>
            <p class="font-semibold w-24 text-right">@npr($item->lineTotal())</p>
            <form action="{{ route('cart.destroy', $item) }}" method="POST">
                @csrf @method('DELETE')
                <button type="submit" class="cart-remove-btn">Remove</button>
            </form>
        </div>
    @endforeach
</div>
<div class="mt-6 card p-6 flex justify-between items-center">
    <span class="text-lg font-semibold">Subtotal: @npr($cart->subtotal())</span>
    <a href="{{ route('checkout.show') }}" class="btn-primary px-6 py-2.5 rounded-[10px] font-medium">Checkout</a>
</div>

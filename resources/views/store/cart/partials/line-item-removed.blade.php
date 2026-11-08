<div id="cart-line-{{ $itemId }}" hx-swap-oob="delete"></div>

<div id="cart-summary" hx-swap-oob="outerHTML">
    @include('store.cart.partials.summary', ['summary' => $summary])
</div>

<span id="cart-badge" hx-swap-oob="innerHTML">@include('store.cart.badge', ['count' => $summary['item_count']])</span>

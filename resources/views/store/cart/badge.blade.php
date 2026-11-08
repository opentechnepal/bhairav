@if($count > 0)
    <span class="cart-badge-count">{{ $count }}</span>
@else
    <span class="cart-badge-empty" aria-hidden="true"></span>
@endif

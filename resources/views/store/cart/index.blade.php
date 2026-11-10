@extends('store.layout')

@section('title', 'Cart')

@section('content')
<h1 class="text-2xl font-semibold mb-6 store-text">Shopping cart</h1>

@if(empty($summary['items']))
    <p class="store-text-muted">Your cart is empty. <a href="{{ route('products.index') }}" class="text-shop-primary">Continue shopping</a></p>
@else
    <div id="cart-lines" class="space-y-4">
        @foreach($summary['items'] as $item)
            @include('store.cart.partials.line-item', ['item' => $item])
        @endforeach
    </div>

    @include('store.cart.partials.summary', ['summary' => $summary])
@endif
@endsection


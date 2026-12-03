@extends('store.layout')

@section('title', 'Cart')

@section('content')
<div class="mb-6 flex items-baseline justify-between">
    <h1 class="text-2xl font-semibold store-text">Shopping cart</h1>
    @if(!empty($summary['items']))
        <p class="text-sm store-text-muted">
            {{ $summary['item_count'] }} {{ Str::plural('item', $summary['item_count']) }}
        </p>
    @endif
</div>

@if(empty($summary['items']))
    <div class="card px-6 py-16 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full" style="background-color: var(--shop-surface-muted);">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="color: var(--shop-text-muted);" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
            </svg>
        </span>
        <h2 class="mt-4 text-lg font-semibold store-text">Your cart is empty</h2>
        <p class="mt-1 text-sm store-text-muted">Add products to get started.</p>
        <a href="{{ route('products.index') }}" class="btn-primary mt-6 inline-flex px-6 py-2.5 rounded-[10px] text-sm font-semibold">
            Continue shopping
        </a>
    </div>
@else
    <div class="lg:grid lg:grid-cols-[1fr_360px] lg:items-start lg:gap-8">
        <ul id="cart-lines" class="space-y-4">
            @foreach($summary['items'] as $item)
                @include('store.cart.partials.line-item', ['item' => $item])
            @endforeach
        </ul>

        @include('store.cart.partials.summary', ['summary' => $summary])
    </div>
@endif
@endsection

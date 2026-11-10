@extends('store.layout')

@section('title', 'Order Confirmed')

@section('content')
<div class="max-w-lg mx-auto text-center card p-8">
    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
    </div>
    <h1 class="text-2xl font-semibold mb-2">Order placed!</h1>
    <p class="store-text-secondary mb-6">Thank you for your order.</p>

    <div class="bg-[var(--shop-surface-muted)] rounded-lg p-4 mb-6 text-left space-y-2">
        <div class="flex justify-between">
            <span class="store-text-muted">Order number</span>
            <span class="font-mono font-semibold">{{ $order->order_number }}</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Status</span>
            <span class="font-medium">{{ $order->status->customerLabel() }}</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Total</span>
            <span class="font-semibold">@npr($order->total)</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Payment</span>
            <span>{{ ucfirst(str_replace('_', ' ', $order->payment_method ?? 'cod')) }}</span>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('orders.show', $order) }}" class="btn-primary">Track order</a>
        <a href="{{ route('products.index') }}" class="btn-secondary">Continue shopping</a>
    </div>
</div>
@endsection

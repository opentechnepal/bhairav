@extends('store.layout')

@section('title', 'Order Confirmed')

@section('content')
<div class="max-w-lg mx-auto text-center card p-8 md:p-10">
    <div class="checkmark-circle mx-auto mb-6" aria-hidden="true">
        <svg class="checkmark-icon" viewBox="0 0 52 52">
            <circle class="checkmark-circle-bg" cx="26" cy="26" r="25" fill="none"/>
            <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
        </svg>
    </div>

    <h1 class="font-display text-3xl store-text mb-2">Order placed!</h1>
    <p class="store-text-secondary mb-8">Thank you for your order. We will keep you updated on its progress.</p>

    <div class="bg-[var(--shop-surface-muted)] border border-[var(--shop-border)] rounded-xl p-5 mb-8 text-left space-y-3 text-sm">
        <div class="flex justify-between">
            <span class="store-text-muted">Order number</span>
            <span class="font-mono font-semibold store-text">{{ $order->order_number }}</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Status</span>
            <span class="font-medium store-text">{{ $order->status->customerLabel() }}</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Total</span>
            <span class="font-semibold store-text">@npr($order->total)</span>
        </div>
        <div class="flex justify-between">
            <span class="store-text-muted">Payment</span>
            <span class="store-text">{{ ucfirst(str_replace('_', ' ', $order->payment_method ?? 'cod')) }}</span>
        </div>
        @if($order->items->isNotEmpty())
            <div class="pt-3 border-t border-[var(--shop-border)] space-y-1">
                @foreach($order->items as $item)
                    <div class="flex justify-between store-text-secondary">
                        <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                        <span>@npr($item->line_total)</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('account.orders.show', $order) }}" class="btn-primary px-6 py-3 rounded-[10px]">Track order</a>
        <a href="{{ route('products.index') }}" class="btn-secondary px-6 py-3 rounded-[10px]">Continue shopping</a>
    </div>
</div>
@endsection

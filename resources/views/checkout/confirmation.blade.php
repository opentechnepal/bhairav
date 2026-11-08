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

    <h1 class="font-display text-3xl text-gray-900 mb-2">Order placed!</h1>
    <p class="text-gray-600 mb-8">Thank you for your order. We will keep you updated on its progress.</p>

    <div class="bg-gray-50 rounded-xl p-5 mb-8 text-left space-y-3 text-sm">
        <div class="flex justify-between">
            <span class="text-gray-500">Order number</span>
            <span class="font-mono font-semibold">{{ $order->order_number }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Status</span>
            <span class="font-medium">{{ $order->status->customerLabel() }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Total</span>
            <span class="font-semibold">@npr($order->total)</span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Payment</span>
            <span>{{ ucfirst(str_replace('_', ' ', $order->payment_method ?? 'cod')) }}</span>
        </div>
        @if($order->items->isNotEmpty())
            <div class="pt-3 border-t border-gray-200 space-y-1">
                @foreach($order->items as $item)
                    <div class="flex justify-between text-gray-600">
                        <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                        <span>@npr($item->line_total)</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('account.orders.show', $order) }}" class="btn-primary px-6 py-3 rounded-xl">Track order</a>
        <a href="{{ route('shop.index') }}" class="btn-secondary px-6 py-3 rounded-xl">Continue shopping</a>
    </div>
</div>
@endsection

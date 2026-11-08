@extends('account.layout')

@section('title', $order->itemsSummary())

@section('account')
<div class="mb-6">
    <a href="{{ route('account.orders.index') }}" class="text-sm text-shop-primary hover:underline">← Back to orders</a>
</div>

<div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div>
        <h1 class="section-title">{{ $order->itemsSummary() }}</h1>
        <p class="text-sm text-gray-500 mt-2">
            <span class="font-mono text-gray-600">{{ $order->order_number }}</span>
            · Placed {{ $order->created_at->format('F j, Y \a\t g:i A') }}
        </p>
        <p class="mt-3">
            <span class="order-status-pill order-status-pill--{{ $order->status->value }}">{{ $order->status->customerLabel() }}</span>
        </p>
    </div>

    @if($order->canBeCancelledByCustomer())
        <div class="shrink-0">
            <x-account.cancel-order-dialog :order="$order" />
        </div>
    @endif
</div>

@if(session('success'))
    <x-alert type="success" class="mt-6">{{ session('success') }}</x-alert>
@endif

@if(session('error'))
    <x-alert type="error" class="mt-6">{{ session('error') }}</x-alert>
@endif

@if($order->hasFailedPayment())
    <x-alert type="warning" class="mt-6">
        Your payment did not go through. You can try paying again below, or cancel the order if you no longer want it.
    </x-alert>
@endif

<div class="mt-8 grid lg:grid-cols-2 gap-8">
    <div class="card p-6">
        <h2 class="font-semibold mb-4">Delivery status</h2>
        <x-order-timeline :order="$order" />
        @if(filled($order->tracking_number))
            <p class="mt-4 text-sm text-gray-600">
                Tracking: <span class="font-mono font-medium">{{ $order->tracking_number }}</span>
            </p>
        @endif
    </div>

    <div class="card p-6">
        <h2 class="font-semibold mb-4">Summary</h2>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between"><dt class="text-gray-500">Subtotal</dt><dd>@npr($order->subtotal)</dd></div>
            @if($order->discount_amount > 0)
                <div class="flex justify-between text-green-700"><dt>Discount</dt><dd>−@npr($order->discount_amount)</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-gray-500">Shipping</dt><dd>@npr($order->shipping_amount)</dd></div>
            <div class="flex justify-between font-bold text-base pt-2 border-t"><dt>Total</dt><dd>@npr($order->total)</dd></div>
            <div class="flex justify-between pt-2"><dt class="text-gray-500">Payment</dt><dd>{{ ucfirst(str_replace('_', ' ', $order->payment_method ?? 'cod')) }}</dd></div>
            @if($order->payment_status)
                <div class="flex justify-between"><dt class="text-gray-500">Payment status</dt><dd>{{ $order->payment_status->getLabel() }}</dd></div>
            @endif
        </dl>
    </div>
</div>

<div class="card p-6 mt-8">
    <h2 class="font-semibold mb-4">Items</h2>
    <ul class="divide-y divide-gray-100">
        @foreach($order->items as $item)
            <li class="flex items-center gap-4 py-4">
                @if($item->product?->imageUrl())
                    <img src="{{ $item->product->imageUrl() }}" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover bg-stone-100" loading="lazy">
                @else
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-400" aria-hidden="true">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-900">{{ $item->product_name }}</p>
                    @if($item->variant_label ?? $item->variant_name)
                        <p class="text-sm text-gray-500 mt-0.5">{{ $item->variant_label ?? $item->variant_name }}</p>
                    @endif
                    <p class="text-sm text-gray-500 mt-1">Qty {{ $item->quantity }} · @npr($item->unit_price) each</p>
                </div>
                <p class="font-semibold text-gray-900 shrink-0">@npr($item->line_total)</p>
            </li>
        @endforeach
    </ul>
</div>

@if($order->canViewPaymentInstructions())
    <a href="{{ route('orders.payment-instructions', $order) }}" class="inline-flex mt-6 btn-primary px-6 py-3 rounded-xl">
        View payment instructions
    </a>
@endif

@if($order->canPayOnline())
    <form action="{{ route('orders.pay', $order) }}" method="POST" class="mt-6">
        @csrf
        <button type="submit" class="btn-primary px-6 py-3 rounded-xl">
            {{ $order->hasFailedPayment() ? 'Try payment again' : 'Pay now' }}
        </button>
    </form>
@endif
@endsection

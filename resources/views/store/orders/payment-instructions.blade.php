@extends('store.layout')

@section('title', 'Payment instructions')

@section('content')
<div class="max-w-lg mx-auto bg-white p-6 rounded-lg shadow space-y-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $shop->manualPaymentLabel() }}</h1>
        <p class="text-sm text-gray-500 mt-1">Order {{ $order->order_number }} · @npr($order->total)</p>
        @if($order->isManualPayment() && $order->payment_status === \App\Enums\OrderPaymentStatus::Pending)
            <p class="mt-2 text-amber-700 text-sm">Pay the exact order total using one of the options below, then wait for the shop to confirm your payment.</p>
        @endif
    </div>

    @include('store.partials.manual-payment-methods', ['shop' => $shop])

    <div class="rounded-md bg-gray-50 p-4 text-sm text-gray-600">
        After you pay, the merchant will verify your transfer and update your order. You do not need to submit proof here.
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ route('orders.show', $order) }}" class="btn-primary px-4 py-2 rounded-md text-sm">View order</a>
        <a href="{{ route('home') }}" class="text-sm text-gray-600 hover:underline py-2">Continue shopping</a>
    </div>
</div>
@endsection

@extends('store.layout')

@section('title', 'Payment instructions')

@section('content')
<div class="max-w-lg mx-auto card p-6 space-y-6">
    <div>
        <h1 class="section-title">{{ $shop->manualPaymentLabel() }}</h1>
        <p class="text-sm store-text-muted mt-1">Order {{ $order->order_number }} · @npr($order->total)</p>
        @if($order->isManualPayment() && $order->payment_status === \App\Enums\OrderPaymentStatus::Pending)
            <p class="mt-2 text-amber-700 dark:text-amber-300 text-sm">Pay the exact order total using one of the options below, then wait for the shop to confirm your payment.</p>
        @endif
    </div>

    @include('store.partials.manual-payment-methods', ['shop' => $shop])

    <div class="rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] p-4 text-sm store-text-secondary">
        After you pay, the merchant will verify your transfer and update your order. You do not need to submit proof here.
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('orders.show', $order) }}" class="btn-primary px-5 py-2.5 rounded-[10px] text-sm">View order</a>
        <a href="{{ route('home') }}" class="btn-secondary px-4 py-2.5 rounded-[10px] text-sm">Continue shopping</a>
    </div>
</div>
@endsection

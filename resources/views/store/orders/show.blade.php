@extends('store.layout')

@section('title', 'Order '.$order->order_number)

@section('content')
<div class="bg-[var(--shop-surface)] p-6 rounded-lg shadow">
    <h1 class="text-2xl font-semibold">Order {{ $order->order_number }}</h1>
    <p class="text-sm store-text-muted mt-1">
        Status: <span class="font-medium store-text">{{ $order->status->customerLabel() }}</span>
    </p>
    @if(filled($order->tracking_number))
        <p class="text-sm store-text-secondary mt-2">
            Tracking: <span class="font-mono font-medium">{{ $order->tracking_number }}</span>
        </p>
    @endif

    <div class="mt-6 space-y-2">
        @foreach($order->items as $item)
            <div class="flex justify-between border-b py-2">
                <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                <span>@npr($item->line_total)</span>
            </div>
        @endforeach
    </div>

    <div class="mt-4 text-right font-semibold text-lg">Total: @npr($order->total)</div>

    @if($order->isManualPayment() && $order->payment_status === \App\Enums\OrderPaymentStatus::Pending)
        <a href="{{ route('orders.payment-instructions', $order) }}" class="inline-block mt-6 btn-primary px-6 py-2 rounded-md">
            View payment instructions
        </a>
        <p class="mt-2 text-sm store-text-muted">Awaiting merchant confirmation after you pay.</p>
    @endif

    @if($order->payment_status === \App\Enums\OrderPaymentStatus::Pending && ! $order->isCod() && ! $order->isManualPayment())
        <form action="{{ route('orders.pay', $order) }}" method="POST" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary px-6 py-2 rounded-md">Pay now</button>
        </form>
    @endif
</div>
@endsection

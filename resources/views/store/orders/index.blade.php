@extends('store.layout')

@section('title', 'My orders')

@section('content')
<h1 class="text-2xl font-semibold mb-6">My orders</h1>
<div class="space-y-4">
    @forelse($orders as $order)
        <div class="bg-[var(--shop-surface)] p-4 rounded-lg shadow flex justify-between items-center">
            <div>
                <p class="font-semibold">{{ $order->order_number }}</p>
                <p class="text-sm store-text-muted">{{ $order->created_at->format('M d, Y') }} · {{ $order->status->customerLabel() }}</p>
            </div>
            <div class="text-right">
                <p class="font-semibold">@npr($order->total)</p>
                <a href="{{ route('orders.show', $order) }}" class="text-sm text-shop-primary">View</a>
            </div>
        </div>
    @empty
        <p class="store-text-muted">No orders yet.</p>
    @endforelse
</div>
{{ $orders->links() }}
@endsection

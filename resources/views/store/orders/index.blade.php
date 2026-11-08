@extends('store.layout')

@section('title', 'My orders')

@section('content')
<h1 class="text-2xl font-bold mb-6">My orders</h1>
<div class="space-y-4">
    @forelse($orders as $order)
        <div class="bg-white p-4 rounded-lg shadow flex justify-between items-center">
            <div>
                <p class="font-semibold">{{ $order->order_number }}</p>
                <p class="text-sm text-gray-500">{{ $order->created_at->format('M d, Y') }} · {{ $order->status->customerLabel() }}</p>
            </div>
            <div class="text-right">
                <p class="font-bold">@npr($order->total)</p>
                <a href="{{ route('orders.show', $order) }}" class="text-sm text-shop-primary">View</a>
            </div>
        </div>
    @empty
        <p class="text-gray-500">No orders yet.</p>
    @endforelse
</div>
{{ $orders->links() }}
@endsection

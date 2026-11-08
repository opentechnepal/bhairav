<div class="space-y-4">
    @forelse($orders as $order)
        <a href="{{ route('account.orders.show', $order) }}" class="order-card card p-4 flex items-center gap-4 hover:shadow-md transition">
            <div class="order-card-thumb shrink-0">
                @if($imageUrl = $order->firstItemImageUrl())
                    <img src="{{ $imageUrl }}" alt="" class="h-16 w-16 rounded-xl object-cover bg-stone-100" loading="lazy">
                @else
                    <span class="flex h-16 w-16 items-center justify-center rounded-xl bg-stone-100 text-stone-400" aria-hidden="true">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"/></svg>
                    </span>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <p class="font-semibold text-gray-900 line-clamp-2">{{ $order->itemsSummary() }}</p>
                <p class="text-xs font-mono text-gray-400 mt-1">{{ $order->order_number }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                    <span>{{ $order->created_at->format('M d, Y') }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="order-status-pill order-status-pill--{{ $order->status->value }}">{{ $order->status->customerLabel() }}</span>
                </div>
            </div>

            <div class="text-right shrink-0">
                <p class="font-bold text-gray-900">@npr($order->total)</p>
                <span class="text-sm text-shop-primary">View →</span>
            </div>
        </a>
    @empty
        <x-empty-state icon="box" title="No orders yet" description="When you place an order, it will appear here.">
            <a href="{{ route('shop.index') }}" class="btn-primary px-5 py-2.5 rounded-xl text-sm">Start shopping</a>
        </x-empty-state>
    @endforelse
</div>

@if($orders->hasPages())
    <div class="mt-6">{{ $orders->withQueryString()->links() }}</div>
@endif

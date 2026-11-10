@extends('store.layout')

@section('title', 'Checkout')

@section('content')
<div class="max-w-4xl mx-auto" x-data="{ step: 1, addressId: '', province: '', district: '' }">
    <h1 class="text-2xl font-semibold mb-6 store-text">Checkout</h1>

    <div class="flex gap-2 mb-8 text-sm">
        @foreach(['Address', 'Delivery', 'Review', 'Confirm'] as $i => $label)
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-semibold"
                      :class="step === {{ $i + 1 }} ? 'bg-[var(--shop-primary)] text-white' : (step > {{ $i + 1 }} ? 'bg-[var(--shop-accent)] text-white' : 'border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] store-text-muted')">
                    {{ $i + 1 }}
                </span>
                <span :class="step === {{ $i + 1 }} ? 'font-semibold' : 'store-text-muted'">{{ $label }}</span>
                @if($i < 3)<span class="store-text-muted mx-1">→</span>@endif
            </div>
        @endforeach
    </div>

    <form action="{{ route('checkout.store') }}" method="POST" id="checkout-form">
        @csrf
        <input type="hidden" name="address_id" x-model="addressId">
        <input type="hidden" name="province" x-model="province">
        <input type="hidden" name="district" x-model="district">

        {{-- Step 1: Address --}}
        <div x-show="step === 1" class="card p-6">
            <h2 class="font-semibold text-lg mb-4">Shipping address</h2>
            <div id="address-panel"
                 hx-get="{{ route('checkout.address') }}"
                 hx-trigger="load"
                 hx-swap="innerHTML">
                <p class="store-text-muted">Loading addresses…</p>
            </div>
            <div class="flex justify-end mt-6">
                <button type="button" class="btn-primary"
                        @click="if(!province && !addressId) { alert('Please select or enter a shipping address.'); return; } step = 2; htmx.ajax('GET', '{{ route('checkout.delivery') }}?province=' + province + '&district=' + district, '#delivery-panel')">
                    Continue to delivery →
                </button>
            </div>
        </div>

        {{-- Step 2: Delivery --}}
        <div x-show="step === 2" class="card p-6">
            <h2 class="font-semibold text-lg mb-4">Delivery</h2>
            <div id="delivery-panel">
                @include('store.checkout.partials.delivery', ['summary' => $summary, 'shippingCost' => $summary['shipping_cost']])
            </div>
            <div class="flex justify-between mt-6">
                <button type="button" class="btn-secondary" @click="step = 1">← Back</button>
                <button type="button" class="btn-primary"
                        @click="step = 3; htmx.ajax('GET', '{{ route('checkout.review') }}?province=' + province + '&district=' + district, '#review-panel')">
                    Continue to review →
                </button>
            </div>
        </div>

        {{-- Step 3: Review --}}
        <div x-show="step === 3" class="card p-6">
            <h2 class="font-semibold text-lg mb-4">Review your order</h2>
            <div id="review-panel">
                @include('store.checkout.partials.review', ['summary' => $summary, 'gateways' => \App\Support\PaymentGateways::available($shop), 'request' => request()])
            </div>
            <div class="flex justify-between mt-6">
                <button type="button" class="btn-secondary" @click="step = 2">← Back</button>
                <button type="submit" class="btn-primary">Place order</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('address-selected', (e) => {
    const detail = e.detail;
    const root = document.querySelector('[x-data]');
    if (root && root._x_dataStack) {
        root._x_dataStack[0].addressId = detail.id || '';
        root._x_dataStack[0].province = detail.province || '';
        root._x_dataStack[0].district = detail.district || '';
    }
});
document.addEventListener('address-form-filled', (e) => {
    const detail = e.detail;
    const root = document.querySelector('[x-data]');
    if (root && root._x_dataStack) {
        root._x_dataStack[0].addressId = '';
        root._x_dataStack[0].province = detail.province || '';
        root._x_dataStack[0].district = detail.district || '';
    }
});
</script>
@endsection

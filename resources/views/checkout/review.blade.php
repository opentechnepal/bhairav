@extends('store.layout')

@section('title', 'Checkout — Review')

@section('content')
<div class="max-w-4xl mx-auto">
    <x-checkout-steps :current="2" />
    <h1 class="section-title mt-6 mb-6">Review your order</h1>

    @if(session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <div class="grid lg:grid-cols-5 gap-8">
        <form action="{{ route('checkout.store') }}" method="POST" class="lg:col-span-3 space-y-6">
            @csrf
                <div class="card p-6">
                    <h2 class="font-semibold text-lg mb-4">Order items</h2>
                    <ul class="space-y-3">
                        @foreach($summary['items'] as $item)
                            <li class="flex justify-between text-sm gap-4">
                                <span>{{ $item['product']['name'] }}
                                    @if($item['variant'])<span class="store-text-muted">({{ $item['variant']['name'] }})</span>@endif
                                    × {{ $item['quantity'] }}
                                </span>
                                <span class="font-medium shrink-0">@npr($item['subtotal'])</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card p-6">
                    <h2 class="font-semibold text-lg mb-4">Payment method</h2>
                    <div class="space-y-3" id="payment-methods">
                        @if(in_array('cod', $gateways))
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer has-[:checked]:border-shop-primary">
                                <input type="radio" name="payment_method" value="cod" checked>
                                <span>Cash on Delivery</span>
                            </label>
                        @endif
                        @if(in_array('manual', $gateways))
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer has-[:checked]:border-shop-primary">
                                <input type="radio" name="payment_method" value="bank_transfer" id="payment-manual">
                                <span>{{ $shop->manualPaymentLabel() }}</span>
                            </label>
                            <div id="manual-payment-details" class="hidden mt-2 space-y-3">
                                @include('store.partials.manual-payment-methods', ['shop' => $shop])
                            </div>
                        @endif
                        @if(in_array('esewa', $gateways))
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer has-[:checked]:border-shop-primary">
                                <input type="radio" name="payment_method" value="esewa">
                                <span>eSewa</span>
                            </label>
                        @endif
                        @if(in_array('khalti', $gateways))
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer has-[:checked]:border-shop-primary">
                                <input type="radio" name="payment_method" value="khalti">
                                <span>Khalti</span>
                            </label>
                        @endif
                    </div>

                    <div class="mt-4">
                        <label class="block text-sm font-medium mb-1">Order notes (optional)</label>
                        <textarea name="notes" rows="2" class="input-field" placeholder="Delivery instructions…"></textarea>
                    </div>

                    <button type="submit" class="mt-6 w-full btn-primary py-3 rounded-[10px] font-semibold">Place order</button>
                </div>
        </form>

        <div class="lg:col-span-2">
            @include('checkout.partials.order-summary', compact('summary'))
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleManualPaymentDetails() {
    const panel = document.getElementById('manual-payment-details');
    const selected = document.querySelector('input[name="payment_method"]:checked');
    if (!panel) return;
    panel.classList.toggle('hidden', !selected || selected.value !== 'bank_transfer');
}

document.getElementById('payment-manual')?.addEventListener('change', toggleManualPaymentDetails);
document.querySelectorAll('input[name="payment_method"]').forEach(el => {
    el.addEventListener('change', toggleManualPaymentDetails);
});
toggleManualPaymentDetails();
</script>
@endpush
@endsection

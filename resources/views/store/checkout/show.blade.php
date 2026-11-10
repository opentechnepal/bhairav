@extends('store.layout')

@section('title', 'Checkout')

@section('content')
<h1 class="text-2xl font-semibold mb-6">Checkout</h1>
<div class="grid lg:grid-cols-2 gap-8">
    <form action="{{ route('checkout.store') }}" method="POST" class="card p-6 space-y-4">
        @csrf
        <h2 class="font-semibold text-lg">Contact & shipping</h2>
        <div>
            <label class="block text-sm font-medium">Full name</label>
            <input name="name" value="{{ old('name', auth()->user()?->name) }}" required class="input-field">
        </div>
        <div>
            <label class="block text-sm font-medium">Email</label>
            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required class="input-field">
        </div>
        <div>
            <label class="block text-sm font-medium">Phone (98xxxxxxxx)</label>
            <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required pattern="98[0-9]{8}" class="input-field">
        </div>
        <div>
            <label class="block text-sm font-medium">Province</label>
            <select name="province" id="province" required class="input-field">
                <option value="">Select province</option>
                @foreach(array_keys($provinces) as $province)
                    <option value="{{ $province }}" @selected(old('province') === $province)>{{ $province }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">District</label>
            <select name="district" id="district" required class="input-field">
                <option value="">Select district</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">Municipality</label>
            <select name="municipality" id="municipality" class="input-field">
                <option value="">Select municipality (or type below)</option>
            </select>
            <input name="municipality_text" id="municipality_text" value="{{ old('municipality') }}" placeholder="Or enter municipality manually" class="input-field mt-2">
        </div>
        <div>
            <label class="block text-sm font-medium">Ward</label>
            <select name="ward" id="ward" class="input-field">
                <option value="">Select ward</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">Street / Tole</label>
            <input name="street" value="{{ old('street') }}" required class="input-field">
        </div>

        <h2 class="font-semibold text-lg pt-4">Payment</h2>
        @if($shop->esewa_enabled)
            <label class="flex items-center gap-2">
                <input type="radio" name="payment_gateway" value="esewa" @checked(old('payment_gateway', 'esewa') === 'esewa') required>
                eSewa
            </label>
        @endif
        @if($shop->khalti_enabled)
            <label class="flex items-center gap-2">
                <input type="radio" name="payment_gateway" value="khalti" @checked(old('payment_gateway') === 'khalti')>
                Khalti
            </label>
        @endif
        @if($shop->cod_enabled)
            <label class="flex items-center gap-2">
                <input type="radio" name="payment_gateway" value="cod" @checked(old('payment_gateway') === 'cod')>
                Cash on Delivery
            </label>
        @endif
        @if($shop->manualPaymentConfigured())
            <label class="flex items-center gap-2">
                <input type="radio" name="payment_gateway" value="manual" id="payment-manual" @checked(old('payment_gateway') === 'manual')>
                {{ $shop->manualPaymentLabel() }}
            </label>
            <div id="manual-payment-details" class="hidden ml-6 mt-2 space-y-3 border-l-2 border-[var(--shop-border)] pl-4">
                @include('store.partials.manual-payment-methods', ['shop' => $shop])
            </div>
        @endif

        <button type="submit" class="w-full btn-primary py-3 rounded-md font-medium mt-4">Place order</button>
    </form>

    <div class="card p-6 h-fit">
        <h2 class="font-semibold text-lg mb-4">Order summary</h2>
        @foreach($cart->items as $item)
            <div class="flex justify-between text-sm py-2 border-b">
                <span>{{ $item->product->name }} × {{ $item->quantity }}</span>
                <span>@npr($item->lineTotal())</span>
            </div>
        @endforeach
        <div class="flex justify-between py-2 text-sm">
            <span>Shipping</span>
            <span id="shipping-display">From @npr($shop->shipping_flat_rate)</span>
        </div>
        <div class="flex justify-between font-semibold text-lg pt-4">
            <span>Total</span>
            <span>@npr($cart->subtotal() + $shop->shipping_flat_rate)</span>
        </div>
    </div>
</div>

@push('scripts')
<script>
const provinces = @json($provinces);
const municipalities = @json($locations);
const shippingZones = @json($shop->shippingZones->map(fn($z) => ['province' => $z->province, 'district' => $z->district, 'rate' => (float) $z->rate]));
const flatRate = {{ (float) $shop->shipping_flat_rate }};
const subtotal = {{ (float) $cart->subtotal() }};

const provinceEl = document.getElementById('province');
const districtEl = document.getElementById('district');
const municipalityEl = document.getElementById('municipality');
const municipalityTextEl = document.getElementById('municipality_text');
const wardEl = document.getElementById('ward');
const form = document.querySelector('form');

function updateDistricts() {
    districtEl.innerHTML = '<option value="">Select district</option>';
    (provinces[provinceEl.value] || []).forEach(d => {
        const opt = document.createElement('option');
        opt.value = d; opt.textContent = d;
        if (d === @json(old('district'))) opt.selected = true;
        districtEl.appendChild(opt);
    });
    updateMunicipalities();
    updateShippingDisplay();
}

function updateMunicipalities() {
    municipalityEl.innerHTML = '<option value="">Select municipality (or type below)</option>';
    wardEl.innerHTML = '<option value="">Select ward</option>';
    const data = municipalities[districtEl.value];
    if (!data) return;
    (data.municipalities || []).forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.name; opt.textContent = m.name;
        if (m.name === @json(old('municipality'))) opt.selected = true;
        municipalityEl.appendChild(opt);
    });
    updateWards();
}

function updateWards() {
    wardEl.innerHTML = '<option value="">Select ward</option>';
    const data = municipalities[districtEl.value];
    if (!data) return;
    const entry = (data.municipalities || []).find(m => m.name === municipalityEl.value);
    if (!entry) return;
    (entry.wards || []).forEach(w => {
        const opt = document.createElement('option');
        opt.value = w; opt.textContent = 'Ward ' + w;
        if (String(w) === @json(old('ward'))) opt.selected = true;
        wardEl.appendChild(opt);
    });
}

function shippingRate() {
    const province = provinceEl.value;
    const district = districtEl.value;
    const districtZone = shippingZones.find(z => z.district === district);
    if (districtZone) return districtZone.rate;
    const provinceZone = shippingZones.find(z => z.province === province && !z.district);
    if (provinceZone) return provinceZone.rate;
    return flatRate;
}

function updateShippingDisplay() {
    const rate = shippingRate();
    document.getElementById('shipping-display').textContent = 'Rs. ' + rate.toLocaleString();
}

form.addEventListener('submit', () => {
    if (!municipalityEl.value && municipalityTextEl.value) {
        municipalityEl.name = '';
        municipalityTextEl.name = 'municipality';
    } else {
        municipalityTextEl.name = 'municipality_text';
    }
});

provinceEl.addEventListener('change', updateDistricts);
districtEl.addEventListener('change', () => { updateMunicipalities(); updateShippingDisplay(); });
municipalityEl.addEventListener('change', updateWards);

if (provinceEl.value) updateDistricts();

function toggleManualPaymentDetails() {
    const panel = document.getElementById('manual-payment-details');
    const selected = document.querySelector('input[name="payment_gateway"]:checked');
    if (!panel) return;
    panel.classList.toggle('hidden', !selected || selected.value !== 'manual');
}

document.getElementById('payment-manual')?.addEventListener('change', toggleManualPaymentDetails);
document.querySelectorAll('input[name="payment_gateway"]').forEach(el => {
    el.addEventListener('change', toggleManualPaymentDetails);
});
toggleManualPaymentDetails();
</script>
@endpush
@endsection

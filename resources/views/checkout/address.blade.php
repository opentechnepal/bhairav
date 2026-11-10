@extends('store.layout')

@section('title', 'Checkout — Address')

@section('content')
@php
    $defaultAddress = $addresses->firstWhere('is_default') ?? $addresses->first();
    $provinceKeys = array_keys($provinces);
    $selectedProvince = old('province', $defaultAddress?->province);
    if ($selectedProvince && ! in_array($selectedProvince, $provinceKeys, true)) {
        $normalized = preg_replace('/\s+Province$/i', '', $selectedProvince);
        if (in_array($normalized, $provinceKeys, true)) {
            $selectedProvince = $normalized;
        }
    }
    $selectedDistrict = old('district', $defaultAddress?->district);
@endphp

<div class="max-w-3xl mx-auto">
    <x-checkout-steps :current="1" />
    <h1 class="section-title mt-6 mb-6">Shipping address</h1>

    @if(session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <form action="{{ route('checkout.address.store') }}" method="POST" class="card p-6 space-y-6">
        @csrf

        @if($addresses->isNotEmpty())
            <fieldset>
                <legend class="text-sm font-medium store-text-secondary mb-3">Saved addresses</legend>
                <div class="space-y-3">
                    @foreach($addresses as $address)
                        <label class="flex items-start gap-3 p-4 border rounded-xl cursor-pointer hover:border-shop-primary transition has-[:checked]:border-shop-primary has-[:checked]:bg-[var(--shop-surface-muted)]">
                            <input type="radio" name="address_id" value="{{ $address->id }}" class="mt-1" @checked(old('address_id', $defaultAddress?->id) == $address->id)>
                            <div>
                                <p class="font-medium">{{ $address->fullName() }}
                                    @if($address->is_default)<span class="text-[10px] font-semibold uppercase tracking-[0.08em] bg-[var(--shop-primary)] text-white px-2 py-0.5 rounded-md ml-1">Default</span>@endif
                                </p>
                                <p class="text-sm store-text-secondary">{{ $address->street }}, {{ $address->municipality }}, {{ $address->district }}</p>
                                <p class="text-sm store-text-muted">{{ $address->phone }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="relative">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-[var(--shop-border)]"></div></div>
                <div class="relative flex justify-center text-sm"><span class="bg-[var(--shop-surface)] px-3 store-text-muted">or enter a new address</span></div>
            </div>
        @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">First name</label>
                <input name="first_name" value="{{ old('first_name', auth()->user()->name) }}" class="input-field" @if($addresses->isEmpty()) required @endif>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Last name</label>
                <input name="last_name" value="{{ old('last_name') }}" class="input-field">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Phone (98xxxxxxxx)</label>
            <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" pattern="98[0-9]{8}" class="input-field" @if($addresses->isEmpty()) required @endif>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Province</label>
                <select name="province" id="checkout-province" class="input-field" @if($addresses->isEmpty()) required @endif>
                    <option value="">Select province</option>
                    @foreach(array_keys($provinces) as $province)
                        <option value="{{ $province }}" @selected($selectedProvince === $province)>{{ $province }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">District</label>
                <select name="district" id="checkout-district" class="input-field" @if($addresses->isEmpty()) required @endif>
                    <option value="">Select district</option>
                    @if($selectedProvince && $selectedDistrict)
                        <option value="{{ $selectedDistrict }}" selected>{{ $selectedDistrict }}</option>
                    @endif
                </select>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Municipality</label>
                <input name="municipality" value="{{ old('municipality', $defaultAddress?->municipality) }}" class="input-field">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Ward</label>
                <input name="ward" value="{{ old('ward', $defaultAddress?->ward) }}" class="input-field">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Street / Tole</label>
            <input name="street" value="{{ old('street', $defaultAddress?->street) }}" class="input-field" @if($addresses->isEmpty()) required @endif>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Country</label>
            <select name="country_code" class="input-field">
                <option value="NP" selected>Nepal</option>
            </select>
        </div>

        <div class="flex justify-between pt-4">
            <a href="{{ route('cart.index') }}" class="btn-secondary">← Back to cart</a>
            <button type="submit" class="btn-primary px-8 py-3 rounded-[10px]">Continue to review →</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(function() {
    const provinces = @json($provinces);
    const provinceEl = document.getElementById('checkout-province');
    const districtEl = document.getElementById('checkout-district');
    const selectedDistrict = @json($selectedDistrict);

    function fillDistricts() {
        const current = districtEl.value || selectedDistrict || '';
        districtEl.innerHTML = '<option value="">Select district</option>';
        (provinces[provinceEl.value] || []).forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            if (d === current) opt.selected = true;
            districtEl.appendChild(opt);
        });
    }

    provinceEl?.addEventListener('change', fillDistricts);
    if (provinceEl?.value) {
        provinceEl.dispatchEvent(new Event('change'));
    }
})();
</script>
@endpush
@endsection

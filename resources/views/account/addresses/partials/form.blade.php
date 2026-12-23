@php
    $isEdit = isset($address);
    $action = $isEdit ? route('account.addresses.update', $address) : route('account.addresses.store');
    $method = $isEdit ? 'patch' : 'post';
@endphp

<div class="card p-6">
    <h2 class="font-semibold text-lg mb-4">{{ $isEdit ? 'Edit address' : 'New address' }}</h2>

    <form
        action="{{ $action }}"
        method="POST"
        class="space-y-4 max-w-lg"
        hx-post="{{ $action }}"
        hx-target="#address-manager"
        hx-swap="innerHTML"
    >
        @csrf
        @if($isEdit) @method('PATCH') @endif

        <div>
            <label class="block text-sm font-medium store-text-secondary mb-1">Label (optional)</label>
            <input name="label" value="{{ old('label', $address->label ?? '') }}" placeholder="Home, Office…" class="input-field">
            @error('label')
                <p class="auth-error mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">First name</label>
                <input name="first_name" value="{{ old('first_name', $address->first_name ?? auth()->user()->name) }}" class="input-field" required>
                @error('first_name')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">Last name</label>
                <input name="last_name" value="{{ old('last_name', $address->last_name ?? '') }}" class="input-field">
                @error('last_name')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium store-text-secondary mb-1">Phone</label>
            <input name="phone" value="{{ old('phone', $address->phone ?? auth()->user()->phone) }}" placeholder="98XXXXXXXX" pattern="98[0-9]{8}" class="input-field" required>
            <p class="text-xs store-text-muted mt-1">10-digit Nepal mobile number starting with 98 (e.g., 9841234567).</p>
            @error('phone')
                <p class="auth-error mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">Province</label>
                <select name="province" id="addr-province" class="input-field" required>
                    <option value="">Select province</option>
                    @foreach(array_keys($provinces) as $province)
                        <option value="{{ $province }}" @selected(old('province', $address->province ?? '') === $province)>{{ $province }}</option>
                    @endforeach
                </select>
                @error('province')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">District</label>
                <select name="district" id="addr-district" class="input-field" required>
                    <option value="">Select district</option>
                </select>
                @error('district')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">Municipality / City</label>
                <input name="municipality" value="{{ old('municipality', $address->municipality ?? '') }}" placeholder="e.g., Banepa, Kathmandu, Lalitpur, Bhaktapur" class="input-field">
                @error('municipality')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium store-text-secondary mb-1">Ward number</label>
                <input name="ward" value="{{ old('ward', $address->ward ?? '') }}" placeholder="e.g., 4" inputmode="numeric" class="input-field">
                @error('ward')
                    <p class="auth-error mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium store-text-secondary mb-1">Street / Tole</label>
            <input name="street" value="{{ old('street', $address->street ?? '') }}" placeholder="e.g., Tindobato, near Araniko Highway" class="input-field" required>
            @error('street')
                <p class="auth-error mt-1">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm store-text-secondary">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default ?? false)) class="rounded border-[var(--shop-border)] text-shop-primary">
            Set as default address
        </label>
        @error('is_default')
            <p class="auth-error mt-1">{{ $message }}</p>
        @enderror

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-[10px]">Save address</button>
            <button
                type="button"
                class="btn-secondary px-6 py-2.5 rounded-[10px]"
                hx-get="{{ route('account.addresses.index') }}"
                hx-target="#address-manager"
                hx-swap="innerHTML"
            >Cancel</button>
        </div>
    </form>
</div>

<script>
(function() {
    const provinces = @json($provinces);
    const provinceEl = document.getElementById('addr-province');
    const districtEl = document.getElementById('addr-district');
    const oldDistrict = @json(old('district', $address->district ?? ''));

    function fillDistricts() {
        districtEl.innerHTML = '<option value="">Select district</option>';
        (provinces[provinceEl.value] || []).forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            if (d === oldDistrict) opt.selected = true;
            districtEl.appendChild(opt);
        });
    }
    provinceEl?.addEventListener('change', fillDistricts);
    if (provinceEl?.value) fillDistricts();
})();
</script>

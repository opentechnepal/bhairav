<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium">First name</label>
            <input name="first_name" id="addr-first-name" value="{{ auth()->user()?->name }}" class="input-field" required>
        </div>
        <div>
            <label class="block text-sm font-medium">Last name</label>
            <input name="last_name" id="addr-last-name" class="input-field">
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium">Phone (98xxxxxxxx)</label>
        <input name="phone" id="addr-phone" value="{{ auth()->user()?->phone }}" pattern="98[0-9]{8}" class="input-field" required>
    </div>
    <div>
        <label class="block text-sm font-medium">Province</label>
        <select id="addr-province" class="input-field" required>
            <option value="">Select province</option>
            @foreach(array_keys($provinces) as $province)
                <option value="{{ $province }}">{{ $province }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">District</label>
        <select id="addr-district" class="input-field" required>
            <option value="">Select district</option>
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Municipality</label>
        <input id="addr-municipality" class="input-field" placeholder="Municipality">
    </div>
    <div>
        <label class="block text-sm font-medium">Street / Tole</label>
        <input id="addr-street" class="input-field" required>
    </div>

    <div class="flex gap-3">
        <button type="button" class="btn-secondary"
                hx-get="{{ route('checkout.address') }}"
                hx-target="#address-panel">Cancel</button>
        <button type="button" class="btn-primary" onclick="
            const province = document.getElementById('addr-province').value;
            const district = document.getElementById('addr-district').value;
            const first = document.getElementById('addr-first-name').value;
            const last = document.getElementById('addr-last-name').value;
            const phone = document.getElementById('addr-phone').value;
            const street = document.getElementById('addr-street').value;
            const municipality = document.getElementById('addr-municipality').value;
            if(!province || !district || !street || !phone) { alert('Please fill all required fields.'); return; }
            const form = document.getElementById('checkout-form');
            form.querySelector('[name=name]')?.remove();
            ['name','email','phone','province','district','municipality','street'].forEach(f => {
                let el = form.querySelector('[name='+f+']');
                if(!el) { el = document.createElement('input'); el.type='hidden'; el.name=f; form.appendChild(el); }
            });
            form.querySelector('[name=name]').value = (first+' '+last).trim();
            form.querySelector('[name=email]').value = '{{ auth()->user()->email }}';
            form.querySelector('[name=phone]').value = phone;
            form.querySelector('[name=province]').value = province;
            form.querySelector('[name=district]').value = district;
            form.querySelector('[name=municipality]').value = municipality;
            form.querySelector('[name=street]').value = street;
            document.dispatchEvent(new CustomEvent('address-form-filled', { detail: { province, district } }));
            htmx.ajax('GET', '{{ route('checkout.address') }}', '#address-panel');
        ">Use this address</button>
    </div>
</div>

<script>
(function() {
    const provinces = @json($provinces);
    const provinceEl = document.getElementById('addr-province');
    const districtEl = document.getElementById('addr-district');
    provinceEl?.addEventListener('change', () => {
        districtEl.innerHTML = '<option value="">Select district</option>';
        (provinces[provinceEl.value] || []).forEach(d => {
            districtEl.innerHTML += `<option value="${d}">${d}</option>`;
        });
    });
})();
</script>

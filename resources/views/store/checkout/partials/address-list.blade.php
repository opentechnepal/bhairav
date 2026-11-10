<div class="space-y-3">
    @forelse($addresses as $address)
        <label class="flex items-start gap-3 p-4 border rounded-lg cursor-pointer hover:border-primary transition"
               onclick="document.dispatchEvent(new CustomEvent('address-selected', { detail: { id: '{{ $address->id }}', province: '{{ $address->province }}', district: '{{ $address->district }}' } }))">
            <input type="radio" name="selected_address" value="{{ $address->id }}" class="mt-1"
                   @if($address->is_default) checked @endif
                   onclick="document.dispatchEvent(new CustomEvent('address-selected', { detail: { id: '{{ $address->id }}', province: '{{ $address->province }}', district: '{{ $address->district }}' } }))">
            <div>
                <p class="font-medium">{{ $address->fullName() }} @if($address->is_default)<span class="text-xs bg-primary/10 text-primary px-2 py-0.5 rounded">Default</span>@endif</p>
                <p class="text-sm store-text-secondary">{{ $address->street }}, {{ $address->municipality }}, {{ $address->district }}</p>
                <p class="text-sm store-text-muted">{{ $address->phone }}</p>
            </div>
        </label>
    @empty
        <p class="store-text-muted text-sm">No saved addresses yet.</p>
    @endforelse

    <button type="button" class="text-primary text-sm font-medium"
            hx-get="{{ route('checkout.address', ['mode' => 'form']) }}"
            hx-target="#address-panel"
            hx-swap="innerHTML">
        + Add new address
    </button>
</div>

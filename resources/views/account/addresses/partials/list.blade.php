@if(!empty($success))
    <x-alert type="success" class="mb-4">{{ $success }}</x-alert>
@endif

<div class="space-y-4">
    @forelse($addresses as $address)
        <div class="card p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <p class="font-semibold">
                    {{ $address->fullName() }}
                    @if($address->label)<span class="store-text-muted font-normal">· {{ $address->label }}</span>@endif
                    @if($address->is_default)
                        <span class="text-xs bg-shop-primary/10 text-shop-primary px-2 py-0.5 rounded-full ml-1">Default</span>
                    @endif
                </p>
                <p class="text-sm store-text-secondary mt-1">{{ $address->street }}</p>
                <p class="text-sm store-text-muted">{{ $address->municipality }}, {{ $address->district }}, {{ $address->province }}</p>
                <p class="text-sm store-text-muted">{{ $address->phone }}</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                @unless($address->is_default)
                    <button
                        type="button"
                        class="btn-secondary text-xs px-3 py-1.5"
                        hx-patch="{{ route('account.addresses.default', $address) }}"
                        hx-target="#address-manager"
                        hx-swap="innerHTML"
                    >Set default</button>
                @endunless
                <button
                    type="button"
                    class="btn-secondary text-xs px-3 py-1.5"
                    hx-get="{{ route('account.addresses.index', ['mode' => 'form', 'edit' => $address->id]) }}"
                    hx-target="#address-manager"
                    hx-swap="innerHTML"
                >Edit</button>
                <button
                    type="button"
                    class="text-xs text-red-600 hover:underline px-2"
                    hx-delete="{{ route('account.addresses.destroy', $address) }}"
                    hx-target="#address-manager"
                    hx-swap="innerHTML"
                    hx-confirm="Delete this address?"
                >Delete</button>
            </div>
        </div>
    @empty
        <x-empty-state icon="box" title="No saved addresses" description="Add an address for faster checkout.">
            <button
                type="button"
                class="btn-primary px-5 py-2.5 rounded-[10px] text-sm"
                hx-get="{{ route('account.addresses.index', ['mode' => 'form']) }}"
                hx-target="#address-manager"
                hx-swap="innerHTML"
            >Add address</button>
        </x-empty-state>
    @endforelse
</div>

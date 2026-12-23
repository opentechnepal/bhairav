@php
    /** @var \App\Models\Shop $shop */
    $methods = $shop->manualPaymentMethodsForDisplay();
@endphp

@if($shop->manual_payment_instructions)
    <div class="rounded-xl border border-[color-mix(in_srgb,var(--shop-accent)_35%,var(--shop-border))] bg-[color-mix(in_srgb,var(--shop-accent)_10%,var(--shop-surface))] p-4 text-sm text-[var(--shop-text)] whitespace-pre-line">
        {{ $shop->manual_payment_instructions }}
    </div>
@endif

@if($methods->isEmpty())
    <p class="text-sm store-text-muted">Payment details are not configured yet.</p>
@else
    <div class="space-y-4">
        @foreach($methods as $method)
            <div class="rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] p-4 space-y-3">
                <h3 class="font-semibold text-base store-text">{{ $method->label }}</h3>

                @if($method->qrUrl())
                    <div class="text-center">
                        <img
                            src="{{ $method->qrUrl() }}"
                            alt="{{ $method->label }} QR code"
                            class="mx-auto max-w-[220px] rounded-lg border border-[var(--shop-border)] bg-white p-2"
                        >
                        <p class="text-xs store-text-muted mt-2">Scan to pay with {{ $method->label }}</p>
                    </div>
                @endif

                @if($method->detailRows() !== [])
                    <dl class="text-sm space-y-2">
                        @foreach($method->detailRows() as $row)
                            <div class="flex justify-between gap-4">
                                <dt class="store-text-muted shrink-0">{{ $row['label'] }}</dt>
                                <dd class="font-mono text-right break-all store-text" data-copy="{{ $row['value'] }}">{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if($method->instructions)
                    <p class="text-sm store-text-secondary whitespace-pre-line">{{ $method->instructions }}</p>
                @endif
            </div>
        @endforeach
    </div>
@endif

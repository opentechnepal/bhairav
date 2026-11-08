@php
    /** @var \App\Models\Shop $shop */
    $methods = $shop->manualPaymentMethodsForDisplay();
@endphp

@if($shop->manual_payment_instructions)
    <div class="rounded-xl bg-amber-50 border border-amber-100 p-4 text-sm text-amber-900 whitespace-pre-line">
        {{ $shop->manual_payment_instructions }}
    </div>
@endif

@if($methods->isEmpty())
    <p class="text-sm text-gray-500">Payment details are not configured yet.</p>
@else
    <div class="space-y-4">
        @foreach($methods as $method)
            <div class="rounded-xl border border-stone-200 p-4 space-y-3">
                <h3 class="font-semibold text-base">{{ $method->label }}</h3>

                @if($method->qrUrl())
                    <div class="text-center">
                        <img
                            src="{{ $method->qrUrl() }}"
                            alt="{{ $method->label }} QR code"
                            class="mx-auto max-w-[220px] rounded-lg border bg-white p-2"
                        >
                        <p class="text-xs text-gray-500 mt-2">Scan to pay with {{ $method->label }}</p>
                    </div>
                @endif

                @if($method->detailRows() !== [])
                    <dl class="text-sm space-y-2">
                        @foreach($method->detailRows() as $row)
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-600 shrink-0">{{ $row['label'] }}</dt>
                                <dd class="font-mono text-right break-all" data-copy="{{ $row['value'] }}">{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if($method->instructions)
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $method->instructions }}</p>
                @endif
            </div>
        @endforeach
    </div>
@endif

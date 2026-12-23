@props(['order'])

@php
    use App\Support\OrderCancellationReasons;
    $dialogId = 'cancel-order-dialog-'.$order->id;
@endphp

<button
    type="button"
    class="inline-flex items-center justify-center rounded-[10px] border border-[color-mix(in_srgb,var(--shop-danger,#dc2626)_40%,var(--shop-border))] bg-[var(--shop-surface)] px-4 py-2.5 text-sm font-medium text-red-600 dark:text-red-400 transition hover:bg-[color-mix(in_srgb,var(--shop-danger,#dc2626)_10%,transparent)]"
    onclick="document.getElementById(@js($dialogId)).showModal()"
>
    Cancel order
</button>

<dialog id="{{ $dialogId }}" class="cancel-order-dialog" aria-labelledby="{{ $dialogId }}-title">
    <form method="POST" action="{{ route('account.orders.cancel', $order) }}" class="cancel-order-dialog-panel">
        @csrf

        <div class="cancel-order-dialog-header">
            <div>
                <h2 id="{{ $dialogId }}-title" class="text-lg font-semibold text-[var(--shop-text)]">Cancel this order?</h2>
                <p class="mt-1 text-sm text-[var(--shop-text-muted)]">This cannot be undone. Tell us why you are cancelling (optional).</p>
            </div>
            <button
                type="button"
                class="rounded-lg p-2 text-[var(--shop-text-muted)] transition hover:bg-[var(--shop-hover)] hover:text-[var(--shop-text)]"
                aria-label="Close"
                onclick="this.closest('dialog').close()"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <fieldset class="cancel-order-reasons">
            <legend class="sr-only">Cancellation reason</legend>
            <div class="flex flex-wrap gap-2">
                @foreach(OrderCancellationReasons::presets() as $code => $label)
                    <label class="cancel-reason-chip">
                        <input type="radio" name="reason_code" value="{{ $code }}" class="sr-only">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <label for="{{ $dialogId }}-note" class="block text-sm font-medium text-[var(--shop-text-secondary)]">Additional notes (optional)</label>
            <textarea
                id="{{ $dialogId }}-note"
                name="reason_note"
                rows="3"
                maxlength="500"
                class="input-field mt-2 resize-y"
                placeholder="Share any details that might help us improve."
            ></textarea>
        </div>

        <div class="cancel-order-dialog-actions">
            <button
                type="button"
                class="btn-secondary h-11 px-5 rounded-[10px] text-sm"
                onclick="this.closest('dialog').close()"
            >
                Keep order
            </button>
            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-red-600 px-5 text-sm font-medium text-white transition hover:bg-red-700">
                Confirm cancellation
            </button>
        </div>
    </form>
</dialog>

@props(['name' => 'quantity', 'value' => 1, 'min' => 1, 'max' => 99])

<div {{ $attributes->merge(['class' => 'qty-stepper inline-flex items-center rounded-xl border border-gray-200 bg-white']) }}>
    <button type="button" class="qty-stepper-btn" data-qty-action="decrement" aria-label="Decrease quantity">−</button>
    <input
        type="number"
        name="{{ $name }}"
        value="{{ $value }}"
        min="{{ $min }}"
        max="{{ $max }}"
        class="qty-stepper-input"
        aria-label="Quantity"
    >
    <button type="button" class="qty-stepper-btn" data-qty-action="increment" aria-label="Increase quantity">+</button>
</div>

@once
@push('scripts')
<script>
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-qty-action]');
    if (!btn) return;
    const wrap = btn.closest('.qty-stepper');
    const input = wrap?.querySelector('.qty-stepper-input');
    if (!input) return;
    const min = parseInt(input.min || '1', 10);
    const max = parseInt(input.max || '99', 10);
    let val = parseInt(input.value || '1', 10);
    if (btn.dataset.qtyAction === 'increment') val = Math.min(max, val + 1);
    else val = Math.max(min, val - 1);
    input.value = val;
    input.dispatchEvent(new Event('change', { bubbles: true }));
});
</script>
@endpush
@endonce

const nprFormatter = new Intl.NumberFormat('en-NP', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const formatNpr = (amount) => `Rs. ${nprFormatter.format(amount)}`;

const updateLineTotal = (input) => {
    const unit = Number.parseFloat(input.dataset.unitPrice || '0');
    const qty = Number.parseInt(input.value, 10);
    const line = input.closest('[id^="cart-line-"]');
    const totalEl = line?.querySelector('[data-cart-line-total]');

    if (! totalEl || ! Number.isFinite(unit) || ! Number.isFinite(qty) || qty < 0) {
        return;
    }

    totalEl.textContent = formatNpr(unit * qty);
};

const bindCartQtyControl = (root) => {
    root.querySelectorAll('[data-cart-qty-control]:not([data-cart-qty-bound])').forEach((control) => {
        control.dataset.cartQtyBound = 'true';

        const input = control.querySelector('.cart-qty-input');
        const decrease = control.querySelector('[data-cart-qty-decrease]');
        const increase = control.querySelector('[data-cart-qty-increase]');

        if (! input) {
            return;
        }

        let submitTimer;

        const scheduleSubmit = () => {
            clearTimeout(submitTimer);
            submitTimer = window.setTimeout(() => input.form?.requestSubmit(), 400);
        };

        const setQuantity = (next) => {
            const min = Number.parseInt(input.min, 10) || 0;
            const max = Number.parseInt(input.max, 10) || 99;
            const clamped = Math.min(max, Math.max(min, next));

            if (clamped === Number.parseInt(input.value, 10)) {
                return;
            }

            input.value = String(clamped);
            updateLineTotal(input);
            scheduleSubmit();
        };

        input.addEventListener('input', () => {
            updateLineTotal(input);
            scheduleSubmit();
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                clearTimeout(submitTimer);
                input.form?.requestSubmit();
            }
        });

        decrease?.addEventListener('click', () => {
            setQuantity(Number.parseInt(input.value, 10) - 1);
        });

        increase?.addEventListener('click', () => {
            setQuantity(Number.parseInt(input.value, 10) + 1);
        });
    });
};

export const initCartQtyControls = () => {
    bindCartQtyControl(document);

    document.body.addEventListener('htmx:afterSwap', (event) => {
        const target = event.detail.target;

        if (target instanceof HTMLElement) {
            bindCartQtyControl(target);
        }
    });
};

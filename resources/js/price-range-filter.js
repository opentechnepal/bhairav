const formatNpr = (value) => `Rs. ${Number(value).toLocaleString('en-NP')}`;

const parseBound = (value, fallback) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : fallback;
};

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

function submitPriceFilter(form) {
    if (! form) {
        return;
    }

    if (window.htmx) {
        window.htmx.trigger(form, 'submit');

        return;
    }

    form.requestSubmit();
}

function snapToStep(value, minBound, step) {
    return Math.round((value - minBound) / step) * step + minBound;
}

function readState(root) {
    return {
        minBound: parseBound(root.dataset.minBound, 0),
        maxBound: parseBound(root.dataset.maxBound, 0),
        step: parseBound(root.dataset.step, 1),
        min: parseBound(root.dataset.currentMin, parseBound(root.dataset.minBound, 0)),
        max: parseBound(root.dataset.currentMax, parseBound(root.dataset.maxBound, 0)),
    };
}

function writeState(root, state) {
    root.dataset.currentMin = String(state.min);
    root.dataset.currentMax = String(state.max);
}

function syncPriceRangeDisplay(root, state) {
    const display = root.querySelector('[data-price-range-display]');

    if (! display) {
        return;
    }

    const maxLabel = state.max >= state.maxBound ? `${formatNpr(state.max)}+` : formatNpr(state.max);

    display.textContent = `${formatNpr(state.min)} – ${maxLabel}`;
}

function syncHiddenInputs(root, state) {
    const minInput = root.querySelector('[data-price-min-input]');
    const maxInput = root.querySelector('[data-price-max-input]');

    if (! minInput || ! maxInput) {
        return;
    }

    minInput.value = state.min > state.minBound ? String(state.min) : '';
    maxInput.value = state.max < state.maxBound ? String(state.max) : '';
}

function syncResetVisibility(root, state) {
    const reset = root.querySelector('[data-price-reset]');

    if (! reset) {
        return;
    }

    const isFiltered = state.min > state.minBound || state.max < state.maxBound;

    reset.classList.toggle('hidden', ! isFiltered);
}

function valueToPercent(value, state) {
    const range = state.maxBound - state.minBound;

    if (range <= 0) {
        return 0;
    }

    return ((value - state.minBound) / range) * 100;
}

function percentToValue(percent, state) {
    const range = state.maxBound - state.minBound;
    const raw = state.minBound + (percent / 100) * range;

    return clamp(snapToStep(raw, state.minBound, state.step), state.minBound, state.maxBound);
}

function renderPriceRange(root, { applyFilter = false } = {}) {
    const state = readState(root);
    const rail = root.querySelector('[data-price-rail]');
    const fill = root.querySelector('[data-price-range-fill]');
    const handleMin = root.querySelector('[data-price-handle-min]');
    const handleMax = root.querySelector('[data-price-handle-max]');
    const form = root.closest('form');

    if (! rail || ! fill || ! handleMin || ! handleMax) {
        return;
    }

    state.min = clamp(state.min, state.minBound, state.max);
    state.max = clamp(state.max, state.min, state.maxBound);
    writeState(root, state);

    const minPercent = valueToPercent(state.min, state);
    const maxPercent = valueToPercent(state.max, state);
    const inset = 8;
    const trackWidth = Math.max(rail.clientWidth - inset * 2, 0);
    const minOffset = inset + (trackWidth * minPercent / 100);
    const maxOffset = inset + (trackWidth * maxPercent / 100);

    handleMin.style.left = `${minOffset}px`;
    handleMax.style.left = `${maxOffset}px`;
    fill.style.left = `${minOffset}px`;
    fill.style.width = `${Math.max(maxOffset - minOffset, 0)}px`;

    handleMin.setAttribute('aria-valuemin', String(state.minBound));
    handleMin.setAttribute('aria-valuemax', String(state.max));
    handleMin.setAttribute('aria-valuenow', String(state.min));

    handleMax.setAttribute('aria-valuemin', String(state.min));
    handleMax.setAttribute('aria-valuemax', String(state.maxBound));
    handleMax.setAttribute('aria-valuenow', String(state.max));

    syncPriceRangeDisplay(root, state);
    syncHiddenInputs(root, state);
    syncResetVisibility(root, state);

    if (applyFilter) {
        submitPriceFilter(form);
    }
}

function resetPriceRange(root) {
    const state = readState(root);

    state.min = state.minBound;
    state.max = state.maxBound;
    writeState(root, state);

    renderPriceRange(root, { applyFilter: true });
}

function syncPriceRangeFromUrl(root) {
    const state = readState(root);
    const params = new URL(window.location.href).searchParams;

    state.min = params.get('min_price') !== null
        ? parseBound(params.get('min_price'), state.minBound)
        : state.minBound;
    state.max = params.get('max_price') !== null
        ? parseBound(params.get('max_price'), state.maxBound)
        : state.maxBound;

    writeState(root, state);
    renderPriceRange(root);
}

function initPriceRange(root) {
    if (root.dataset.priceRangeReady === '1') {
        syncPriceRangeFromUrl(root);

        return;
    }

    root.dataset.priceRangeReady = '1';

    const rail = root.querySelector('[data-price-rail]');
    const handleMin = root.querySelector('[data-price-handle-min]');
    const handleMax = root.querySelector('[data-price-handle-max]');

    if (! rail || ! handleMin || ! handleMax) {
        return;
    }

    let activeHandle = null;

    const setValueFromPointer = (handle, event) => {
        const rect = rail.getBoundingClientRect();
        const inset = 8;
        const trackWidth = Math.max(rect.width - inset * 2, 1);
        const offset = clamp(event.clientX - rect.left - inset, 0, trackWidth);
        const percent = (offset / trackWidth) * 100;
        const state = readState(root);
        const value = percentToValue(percent, state);

        if (handle === handleMin) {
            state.min = Math.min(value, state.max);
        } else {
            state.max = Math.max(value, state.min);
        }

        writeState(root, state);
        renderPriceRange(root);
    };

    const nearestHandle = (event) => {
        const state = readState(root);
        const rect = rail.getBoundingClientRect();
        const inset = 8;
        const trackWidth = Math.max(rect.width - inset * 2, 1);
        const offset = clamp(event.clientX - rect.left - inset, 0, trackWidth);
        const percent = (offset / trackWidth) * 100;
        const value = percentToValue(percent, state);
        const distanceToMin = Math.abs(value - state.min);
        const distanceToMax = Math.abs(value - state.max);

        return distanceToMin <= distanceToMax ? handleMin : handleMax;
    };

    const startDrag = (handle, event) => {
        activeHandle = handle;
        handle.setPointerCapture(event.pointerId);
        setValueFromPointer(handle, event);
    };

    const onPointerMove = (event) => {
        if (! activeHandle) {
            return;
        }

        setValueFromPointer(activeHandle, event);
    };

    const endDrag = () => {
        if (! activeHandle) {
            return;
        }

        activeHandle = null;
        renderPriceRange(root, { applyFilter: true });
    };

    handleMin.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        startDrag(handleMin, event);
    });

    handleMax.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        startDrag(handleMax, event);
    });

    handleMin.addEventListener('pointermove', onPointerMove);
    handleMax.addEventListener('pointermove', onPointerMove);
    handleMin.addEventListener('pointerup', endDrag);
    handleMax.addEventListener('pointerup', endDrag);
    handleMin.addEventListener('pointercancel', endDrag);
    handleMax.addEventListener('pointercancel', endDrag);

    rail.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[data-price-handle-min], [data-price-handle-max]')) {
            return;
        }

        event.preventDefault();
        startDrag(nearestHandle(event), event);
    });

    root.querySelector('[data-price-reset]')?.addEventListener('click', () => resetPriceRange(root));

    const state = readState(root);

    state.min = parseBound(root.dataset.currentMin, state.minBound);
    state.max = parseBound(root.dataset.currentMax, state.maxBound);
    writeState(root, state);
    renderPriceRange(root);
}

export function initPriceRangeFilters() {
    document.querySelectorAll('[data-price-range-root]').forEach(initPriceRange);

    if (! window.__priceRangeResizeBound) {
        window.__priceRangeResizeBound = true;
        window.addEventListener('resize', () => {
            document.querySelectorAll('[data-price-range-root]').forEach((item) => renderPriceRange(item));
        });
    }

    document.body.addEventListener('htmx:afterSwap', (event) => {
        if (event.detail.target?.id !== 'shop-catalog') {
            return;
        }

        document.querySelectorAll('[data-price-range-root]').forEach(syncPriceRangeFromUrl);
    });
}

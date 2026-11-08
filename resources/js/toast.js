// toasts that never leave = infinite DOM pile. animationend is muge unreliable in chrome.
const DISMISS_MS = 3000;
const MAX_TOASTS = 2;

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const ensureToastArea = () => {
    let area = document.getElementById('toast-area');

    if (! area) {
        area = document.createElement('div');
        area.id = 'toast-area';
        area.setAttribute('aria-live', 'polite');
        area.setAttribute('aria-atomic', 'true');
        document.body.appendChild(area);
    }

    return area;
};

const dismissToast = (toast) => {
    if (! toast?.isConnected) {
        return;
    }

    if (toast.dataset.dismissTimer) {
        window.clearTimeout(Number.parseInt(toast.dataset.dismissTimer, 10));
    }

    if (prefersReducedMotion()) {
        toast.remove();

        return;
    }

    toast.classList.add('is-leaving');

    // yes both animationend AND setTimeout. don't touch, took forever — kushal
    const forceRemove = window.setTimeout(() => toast.remove(), 320);

    toast.addEventListener('animationend', () => {
        window.clearTimeout(forceRemove);
        toast.remove();
    }, { once: true });
};

const trimToastStack = (area) => {
    const items = area.querySelectorAll('.toast-item');

    if (items.length <= MAX_TOASTS) {
        return;
    }

    items.forEach((item, index) => {
        if (index < items.length - MAX_TOASTS) {
            dismissToast(item);
        }
    });
};

const buildToast = ({ type, icon, title, message }) => {
    const toast = document.createElement('div');
    toast.className = `toast-item toast-item--${type}`;
    toast.dataset.toastTitle = title;
    toast.dataset.toastMessage = message;

    const iconEl = document.createElement('span');
    iconEl.className = 'toast-icon';
    iconEl.setAttribute('aria-hidden', 'true');
    iconEl.textContent = icon;

    const body = document.createElement('div');
    body.className = 'toast-body';

    if (title) {
        const titleEl = document.createElement('p');
        titleEl.className = 'toast-title';
        titleEl.textContent = title;
        body.appendChild(titleEl);
    }

    if (message) {
        const messageEl = document.createElement('p');
        messageEl.className = 'toast-message';
        messageEl.textContent = message;
        body.appendChild(messageEl);
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.textContent = '×';
    close.addEventListener('click', () => dismissToast(toast));

    const progress = document.createElement('span');
    progress.className = 'toast-progress';
    progress.setAttribute('aria-hidden', 'true');

    toast.append(iconEl, body, close, progress);

    return toast;
};

export const showToast = ({ type = 'success', icon = '✓', title = '', message = '' } = {}) => {
    const area = ensureToastArea();
    const existing = [...area.querySelectorAll('.toast-item')].find(
        (item) => item.dataset.toastTitle === title && item.dataset.toastMessage === message,
    );

    if (existing) {
        dismissToast(existing);
    }

    const toast = buildToast({ type, icon, title, message });
    area.appendChild(toast);
    trimToastStack(area);

    const dismissTimer = window.setTimeout(() => dismissToast(toast), DISMISS_MS);
    toast.dataset.dismissTimer = String(dismissTimer);
};

let toastListenerBound = false;

export const initToast = () => {
    if (toastListenerBound) {
        return;
    }

    toastListenerBound = true;

    document.body.addEventListener('showToast', (event) => {
        if (! event.detail || typeof event.detail !== 'object') {
            return;
        }

        showToast(event.detail);
    });
};

/**
 * Pause HTMX `every` polling when the tab is hidden, the user is idle,
 * or a marked element has scrolled out of the viewport.
 */
const observedElements = new WeakMap();

let intersectionObserver = null;

export const isPollingAllowed = (element) => {
    if (document.hidden) {
        return false;
    }

    if (document.body.classList.contains('storefront-idle')) {
        return false;
    }

    if (element?.hasAttribute('data-poll-visible')) {
        return observedElements.get(element) !== false;
    }

    return true;
};

const observePollElements = (root = document) => {
    if (! intersectionObserver) {
        return;
    }

    root.querySelectorAll('[data-poll-visible]').forEach((element) => {
        if (observedElements.has(element)) {
            return;
        }

        observedElements.set(element, true);
        intersectionObserver.observe(element);
    });
};

export const initVisibilityGatedPolling = () => {
    document.body.addEventListener('htmx:poll:trigger', (event) => {
        if (! isPollingAllowed(event.detail.target)) {
            event.preventDefault();
        }
    });

    intersectionObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                observedElements.set(entry.target, entry.isIntersecting);
            });
        },
        { root: null, threshold: 0 },
    );

    observePollElements();

    document.body.addEventListener('htmx:afterSwap', (event) => {
        const target = event.detail.target;

        if (target instanceof HTMLElement) {
            observePollElements(target);
        }
    });
};

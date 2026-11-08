const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

let observer = null;
const pendingReveals = new Set();

const revealElement = (element) => {
    element.classList.add('is-visible');
    observer?.unobserve(element);
    pendingReveals.delete(element);
};

const flushPendingReveals = () => {
    [...pendingReveals].forEach(revealElement);
};

const applyRevealDelays = (root = document) => {
    root.querySelectorAll('[data-reveal]').forEach((element, index) => {
        if (element.dataset.revealDelay !== undefined) {
            return;
        }

        const staggerIndex = element.dataset.revealStagger ?? index;
        element.style.setProperty('--reveal-delay', `${Number(staggerIndex) * 80}ms`);
    });
};

const revealVisibleElements = (root = document) => {
    if (prefersReducedMotion()) {
        root.querySelectorAll('[data-reveal]').forEach((element) => {
            element.classList.add('scroll-reveal', 'is-visible');
        });

        return;
    }

    applyRevealDelays(root);

    root.querySelectorAll('[data-reveal]:not(.scroll-reveal)').forEach((element) => {
        element.classList.add('scroll-reveal');
    });

    if (! observer) {
        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (! entry.isIntersecting) {
                        return;
                    }

                    if (document.body.classList.contains('storefront-scrolling')) {
                        pendingReveals.add(entry.target);

                        return;
                    }

                    revealElement(entry.target);
                });
            },
            { root: null, rootMargin: '0px 0px -4% 0px', threshold: 0.08 },
        );
    }

    root.querySelectorAll('[data-reveal].scroll-reveal:not(.is-visible)').forEach((element) => {
        observer.observe(element);
    });
};

export const initScrollReveal = () => {
    revealVisibleElements();

    window.addEventListener('storefront:scroll-end', flushPendingReveals);

    document.body.addEventListener('htmx:afterSwap', (event) => {
        const target = event.detail.target;

        if (target instanceof HTMLElement) {
            revealVisibleElements(target);
        }
    });
};

import { lockBodyForCart, unlockBodyForCart } from './page-scroll-lock';
import { showToast } from './toast';

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isCartDrawerOpen = () => {
    const root = document.querySelector('#cart-sidebar .cart-drawer-root');

    return Boolean(root?.classList.contains('is-open') || root?.classList.contains('is-opening'));
};

export const flyToCart = (sourceEl) => {
    if (prefersReducedMotion() || ! (sourceEl instanceof HTMLElement)) {
        return;
    }

    const cartToggle = document.getElementById('cart-toggle');

    if (! cartToggle) {
        return;
    }

    const from = sourceEl.getBoundingClientRect();
    const to = cartToggle.getBoundingClientRect();
    const fromX = from.left + from.width / 2 - 5;
    const fromY = from.top + from.height / 2 - 5;
    const dx = (to.left + to.width / 2 - 5) - fromX;
    const dy = (to.top + to.height / 2 - 5) - fromY;
    const particle = document.createElement('div');
    particle.className = 'fly-particle';
    particle.style.left = `${fromX}px`;
    particle.style.top = `${fromY}px`;
    particle.style.willChange = 'transform, opacity';
    document.body.appendChild(particle);

    const animation = particle.animate([
        { transform: 'translate3d(0, 0, 0) scale(1)', opacity: 1, offset: 0 },
        { transform: `translate3d(${dx * 0.55}px, ${dy * 0.55 - 36}px, 0) scale(0.7)`, opacity: 0.9, offset: 0.55 },
        { transform: `translate3d(${dx}px, ${dy}px, 0) scale(0.35)`, opacity: 0.85, offset: 1 },
    ], {
        duration: 450,
        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
        fill: 'forwards',
    });

    animation.onfinish = () => {
        particle.remove();
        const badge = document.getElementById('cart-badge');

        if (badge) {
            animateCartBadge(badge);
        }
    };
};

const animateCartBadge = (badgeRoot) => {
    if (prefersReducedMotion()) {
        return;
    }

    const countEl = badgeRoot.querySelector('.cart-badge-count');

    if (countEl) {
        countEl.classList.remove('animate-cart-badge-pop');
        void countEl.offsetWidth;
        countEl.classList.add('animate-cart-badge-pop');
    }
};

const refreshCartBadge = () => {
    const badge = document.getElementById('cart-badge');

    if (! badge || ! window.htmx) {
        return;
    }

    const url = badge.getAttribute('hx-get');

    if (! url) {
        return;
    }

    window.htmx.ajax('GET', url, {
        target: '#cart-badge',
        swap: 'innerHTML',
    });
};

const parseHxTrigger = (xhr) => {
    const header = xhr?.getResponseHeader?.('HX-Trigger');

    if (! header) {
        return null;
    }

    try {
        return JSON.parse(header);
    } catch {
        return null;
    }
};

const productNameFromForm = (form) => {
    const card = form.closest('article');

    if (card) {
        const title = card.querySelector('.product-card-body a.font-medium, .product-card-body a[class*="font-medium"]');

        if (title?.textContent) {
            return title.textContent.trim();
        }
    }

    const heading = document.querySelector('h1');

    return heading?.textContent?.trim() || 'Item';
};

export const initCartEffects = () => {
    let lastCartCount = null;
    let cartDrawerWasOpen = false;

    document.body.addEventListener('htmx:beforeSwap', (event) => {
        if (event.detail.target?.id === 'cart-sidebar') {
            cartDrawerWasOpen = isCartDrawerOpen() || document.body.classList.contains('cart-drawer-open');
        }
    });

    const parseCartCount = (root) => {
        const badge = root.querySelector('.cart-badge-count');

        if (! badge) {
            return 0;
        }

        const value = Number.parseInt(badge.textContent?.trim() ?? '0', 10);

        return Number.isNaN(value) ? 0 : value;
    };

    // HTMX injects cart HTML before this runs — without pointer-events guard in CSS the page is just... locked. muge.
    const settleDrawer = (root) => {
        root.classList.remove('is-opening');
        root.classList.add('is-open');
        root.querySelector('.cart-drawer-overlay')?.style.setProperty('opacity', '1');
        root.querySelector('.cart-drawer')?.style.setProperty('transform', 'translateX(0)');
        lockBodyForCart();
    };

    const openCartDrawer = (root) => {
        root.classList.remove('is-open');

        if (prefersReducedMotion()) {
            settleDrawer(root);

            return;
        }

        root.classList.add('is-opening');
        lockBodyForCart();

        const drawer = root.querySelector('.cart-drawer');

        if (drawer) {
            // animationend ghosted me for 2 hours when tab slept. timeout backup = sanity.
            let settled = false;

            const settle = () => {
                if (settled) {
                    return;
                }

                settled = true;
                root.classList.remove('is-opening');
                root.classList.add('is-open');
            };

            drawer.addEventListener('animationend', settle, { once: true });
            window.setTimeout(settle, 450);
        }
    };

    document.body.addEventListener('htmx:afterSwap', (event) => {
        const target = event.detail.target;

        if (! (target instanceof HTMLElement)) {
            return;
        }

        if (target.id === 'cart-sidebar') {
            const drawerRoot = target.querySelector('.cart-drawer-root');

            if (! drawerRoot) {
                unlockBodyForCart();

                return;
            }

            const alreadyOpen = cartDrawerWasOpen;

            requestAnimationFrame(() => {
                if (alreadyOpen) {
                    settleDrawer(drawerRoot);
                } else {
                    openCartDrawer(drawerRoot);
                }
            });
        }

        if (target.id === 'cart-badge' || target.closest?.('#cart-badge')) {
            const badgeRoot = target.id === 'cart-badge' ? target : target.closest('#cart-badge');
            const nextCount = parseCartCount(badgeRoot);

            if (lastCartCount !== null && nextCount > lastCartCount) {
                animateCartBadge(badgeRoot);
            }

            lastCartCount = nextCount;
        }
    });

    document.body.addEventListener('htmx:afterRequest', (event) => {
        const xhr = event.detail.xhr;
        const elt = event.detail.elt;
        const successful = event.detail.successful;

        if (! xhr || ! successful) {
            return;
        }

        const triggers = parseHxTrigger(xhr);

        if (elt instanceof HTMLFormElement && elt.action.includes('/cart')) {
            const button = elt.querySelector('button[type="submit"]');
            const inlineAdd = elt.dataset.cartInline === 'true' || elt.getAttribute('hx-swap') === 'none';

            if (button && ! prefersReducedMotion()) {
                button.classList.remove('btn-add-pop');
                void button.offsetWidth;
                button.classList.add('btn-add-pop');
            }

            if (inlineAdd) {
                const target = button ?? elt;
                flyToCart(target);
                refreshCartBadge();

                if (! triggers?.showToast) {
                    showToast({
                        type: 'success',
                        icon: '✓',
                        title: productNameFromForm(elt),
                        message: 'Added to cart',
                    });
                }
            }
        }
    });

    const initialBadge = document.getElementById('cart-badge');

    if (initialBadge) {
        lastCartCount = parseCartCount(initialBadge);
    }
};

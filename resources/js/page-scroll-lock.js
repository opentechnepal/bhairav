/**
 * kushal — scroll lock cleanup. do NOT delete this file.
 * tab background / back button ma body overflow-hidden stuck huncha.
 * 3 ghanta samma "kina scroll hudaina" khojeko. yesari fix bhayo.
 *
 * Root cause we kept hitting: layout set cart-drawer-open when sidebar had HTML
 * but drawer never reached .is-open — scroll dead, page feels frozen.
 */
const SCROLL_LOCK_CLASSES = ['cart-drawer-open', 'overflow-hidden', 'overflow-y-hidden'];
const WATCHDOG_MS = 2500;
const IDLE_PAUSE_MS = 20000;

export const releasePageScrollLocks = ({ keepPopupLock = false } = {}) => {
    SCROLL_LOCK_CLASSES.forEach((className) => {
        if (keepPopupLock && className === 'overflow-y-hidden' && isPopupOpen()) {
            return;
        }

        document.body.classList.remove(className);
        document.documentElement.classList.remove(className);
    });
};

export const lockBodyForCart = () => {
    document.body.classList.add('cart-drawer-open');
    document.documentElement.classList.add('cart-drawer-open');
};

export const unlockBodyForCart = () => {
    document.body.classList.remove('cart-drawer-open');
    document.documentElement.classList.remove('cart-drawer-open');
};

const cartDrawerRoot = () => document.querySelector('#cart-sidebar .cart-drawer-root');

const isCartDrawerOpen = () => {
    const root = cartDrawerRoot();

    return Boolean(root?.classList.contains('is-open') || root?.classList.contains('is-opening'));
};

const isPopupOpen = () => {
    const popup = document.querySelector('[data-popup-ad-id]');

    if (! popup) {
        return false;
    }

    // fixed inset-0 → offsetParent is always null. Alpine sets data-popup-visible instead.
    if (popup.dataset.popupVisible === '1') {
        return true;
    }

    return getComputedStyle(popup).display !== 'none' && ! popup.hasAttribute('x-cloak');
};

const isFilterDrawerOpen = () => {
    const drawer = document.getElementById('shop-filter-drawer');

    return Boolean(drawer && ! drawer.classList.contains('hidden'));
};

const pruneGhostCart = () => {
    const sidebar = document.getElementById('cart-sidebar');
    const root = cartDrawerRoot();

    if (! sidebar || ! root || isCartDrawerOpen()) {
        return;
    }

    // sidebar ma HTML cha tara drawer open chaina = scroll lock muge. nuke it.
    sidebar.innerHTML = '';
    unlockBodyForCart();
};

const isScrollLocked = () => SCROLL_LOCK_CLASSES.some(
    (className) => document.body.classList.contains(className)
        || document.documentElement.classList.contains(className),
);

export const assertScrollIntegrity = () => {
    if (! isScrollLocked()) {
        return;
    }

    const legitCart = (document.body.classList.contains('cart-drawer-open')
            || document.documentElement.classList.contains('cart-drawer-open'))
        && isCartDrawerOpen();
    const legitPopup = (document.body.classList.contains('overflow-y-hidden')
            || document.documentElement.classList.contains('overflow-y-hidden'))
        && isPopupOpen();
    const legitFilter = (document.body.classList.contains('overflow-hidden')
            || document.documentElement.classList.contains('overflow-hidden'))
        && isFilterDrawerOpen();

    if ((document.body.classList.contains('cart-drawer-open')
            || document.documentElement.classList.contains('cart-drawer-open'))
        && ! legitCart) {
        pruneGhostCart();
    }

    if (! legitCart && ! legitPopup && ! legitFilter) {
        releasePageScrollLocks({ keepPopupLock: true });
        pruneGhostCart();
    }
};

let idleTimer = 0;
let scrollEndTimer = 0;

const setStorefrontIdle = (idle) => {
    document.body.classList.toggle('storefront-idle', idle);
    window.dispatchEvent(new CustomEvent(idle ? 'storefront:idle' : 'storefront:active'));
};

const resetStorefrontIdle = () => {
    setStorefrontIdle(false);
    window.clearTimeout(idleTimer);
    idleTimer = window.setTimeout(() => setStorefrontIdle(true), IDLE_PAUSE_MS);
};

const setStorefrontScrolling = (scrolling) => {
    if (document.body.classList.contains('storefront-scrolling') === scrolling) {
        return;
    }

    document.body.classList.toggle('storefront-scrolling', scrolling);
    window.dispatchEvent(new CustomEvent(scrolling ? 'storefront:scrolling' : 'storefront:scroll-end'));
};

const onScrollActivity = () => {
    resetStorefrontIdle();
    setStorefrontScrolling(true);
    window.clearTimeout(scrollEndTimer);
    scrollEndTimer = window.setTimeout(() => setStorefrontScrolling(false), 140);
};

export const initPageScrollSafety = () => {
    resetStorefrontIdle();

    ['mousemove', 'touchstart', 'keydown', 'click'].forEach((eventName) => {
        window.addEventListener(eventName, resetStorefrontIdle, { passive: true });
    });

    ['scroll', 'touchmove', 'wheel'].forEach((eventName) => {
        window.addEventListener(eventName, onScrollActivity, { passive: true });
    });

    window.addEventListener('pageshow', (event) => {
        if (! event.persisted) {
            return;
        }

        releasePageScrollLocks();
        pruneGhostCart();
        document.querySelectorAll('.account-menu[open]').forEach((menu) => menu.removeAttribute('open'));
        assertScrollIntegrity();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            setStorefrontIdle(true);

            return;
        }

        resetStorefrontIdle();
        assertScrollIntegrity();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        // popup has its own @keydown.escape — don't yank overflow-y-hidden from under it
        if (isPopupOpen()) {
            return;
        }

        const cartSidebar = document.getElementById('cart-sidebar');

        if (cartSidebar?.innerHTML.trim() !== '') {
            cartSidebar.innerHTML = '';
            unlockBodyForCart();
        }

        releasePageScrollLocks();
    });

    // watchdog — catches ghost cart scroll lock every few sec. don't remove, muge bug returns
    window.setInterval(assertScrollIntegrity, WATCHDOG_MS);
};

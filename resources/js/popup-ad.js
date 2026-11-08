const lockPageScroll = (locked) => {
    document.body.classList.toggle('overflow-y-hidden', locked);
    document.documentElement.classList.toggle('overflow-y-hidden', locked);
};

const dismissPopup = (root) => {
    const cookie = root.dataset.popupCookie;
    const maxAge = root.dataset.popupMaxAge;

    if (cookie && maxAge) {
        document.cookie = `${cookie}=1; path=/; max-age=${maxAge}; SameSite=Lax`;
    }

    root.dataset.popupVisible = '0';
    root.hidden = true;
    lockPageScroll(false);
};

const bindPopup = (root) => {
    if (root.dataset.popupBound === '1') {
        return;
    }

    root.dataset.popupBound = '1';
    lockPageScroll(true);

    root.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('[data-popup-dismiss]') || target.closest('.popup-ad-backdrop')) {
            dismissPopup(root);
        }
    });
};

export const initPopupAds = () => {
    document.querySelectorAll('[data-popup-ad-id]').forEach(bindPopup);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const open = document.querySelector('[data-popup-ad-id][data-popup-visible="1"]:not([hidden])');

        if (! open) {
            return;
        }

        event.stopPropagation();
        dismissPopup(open);
    });
};

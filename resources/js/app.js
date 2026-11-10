

import Alpine from 'alpinejs';
import htmx from 'htmx.org';
import { initCartEffects } from './cart-effects';
import { initCartQtyControls } from './cart-qty';
import { initPageScrollSafety } from './page-scroll-lock';
import { initPriceRangeFilters } from './price-range-filter';
import { initPopupAds } from './popup-ad';
import { initVisibilityGatedPolling } from './visibility-gated-polling';
import { initThemeToggle } from './theme';
import { initToast } from './toast';
import { initAnimations } from './animations';

window.Alpine = Alpine;
window.htmx = htmx;

document.body.addEventListener('htmx:configRequest', (event) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (token) {
        event.detail.headers['X-CSRF-TOKEN'] = token;
    }
});

initThemeToggle();
initPageScrollSafety();
initPopupAds();
initVisibilityGatedPolling();
initAnimations();
initPriceRangeFilters();
initToast();
initCartEffects();
initCartQtyControls();

Alpine.start();

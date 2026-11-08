# `game` branch — storefront polish

Last updated: 2026-07-15

Development branch: **`game`** on [opentechnepal/nepalshop](https://github.com/opentechnepal/nepalshop).  
Base: gaming demo (**Nepal Game Zone**) on `main`, plus UX/animation polish and admin fixes below.

## Checkout this branch

```bash
git fetch origin
git checkout game
composer install
npm ci && npm run build
php artisan migrate --seed   # optional: refresh gaming catalog + media
php artisan serve --port=8001
```

After CSS/JS changes always run `npm run build` and hard-refresh the browser (`Ctrl+Shift+R`).

---

## Storefront UI & animations

| Area | What changed |
|------|----------------|
| **Dark mode** | Default theme is dark (`class="dark"` on `<html>`, `shop-theme` in localStorage). Toggle in header. |
| **Home hero** | Particle canvas behind carousel (home only), CRT scanline overlay (dark mode). |
| **Deals ticker** | Marquee with HOT / NEW / SALE pills. |
| **Sale spotlight** | Animated banner above “Special offers” when sale products exist. |
| **Product grids (mobile)** | Homepage sections use 2-column compact cards (`.product-grid-home`) with square images. |
| **Sale badges** | Gradient `22% OFF` pills on product images (`.badge-sale`), subtle glow pulse in dark mode. |
| **Product cards** | Neon hover glow, scroll reveal, optional stock bar on desktop. |
| **Add to cart** | Fly-to-cart particle, slide-in toasts (`resources/js/toast.js`, `HX-Trigger` from cart API). |
| **Cart drawer** | Dark-themed line items; no re-slide animation on qty/remove (`.is-open` settle state). |
| **Scroll freeze fix** | Cart overlay guard, scroll-lock cleanup on tab wake/bfcache/Escape, particles pause when idle/hidden, hero carousel pauses when tab hidden. |
| **Header categories** | Pill active state with glow (no underline-on-pill clash). |
| **Catalog filters** | “In stock only” toggle uses `data-in-stock` on `#shop-catalog` + `htmx.ajax` (reliable check/uncheck). |
| **Storefront dedup (Jun 2026)** | Single search on `/products`; no header Shop button; price slider; instant category title sync. |

### June 2026 — catalog & navigation polish

| Change | Files |
|--------|--------|
| Hide header search on `/products` | `components/shop/header.blade.php` |
| Remove redundant Shop nav button | `components/shop/header.blade.php` |
| Hide header category pills on home + catalog | `components/shop/header.blade.php` |
| Dual-handle price range slider | `shop/partials/filters-panel.blade.php`, `resources/js/price-range-filter.js` |
| Instant category title + active filter on click | `shop/index.blade.php`, `data-filter-category-label` on filter links |
| Homepage / PDP / cart drawer dedup | `store/home.blade.php`, `hero-slide-panel.blade.php`, `shop/show.blade.php`, `store/cart/drawer.blade.php` |

See [CHANGELOG.md](../CHANGELOG.md) and [features/catalog.md](../features/catalog.md).

### Key files

```
resources/css/app.css              # Theme tokens, product grid, badges, cart drawer
resources/css/gaming-effects.css   # Scanlines, HTMX swap transitions, stock bar
resources/js/cart-effects.js       # Drawer settle, fly-to-cart, badge pop
resources/js/page-scroll-lock.js   # Scroll-lock recovery (bfcache, Escape)
resources/js/toast.js              # Toast stack + auto-dismiss
resources/js/particles.js          # Home hero particles (reduced count on mobile)
resources/js/theme.js              # Dark/light toggle
resources/js/price-range-filter.js   # Catalog price slider
resources/views/shop/index.blade.php           # Filter sync + in-stock handler
resources/views/shop/partials/catalog-body.blade.php  # data-in-stock attribute
resources/views/components/product-card.blade.php
```

---

## API hardening (2026-06-10, commit `102ecea`)

| Change | Details |
|--------|---------|
| **Debug guard** | `PreventDebugInProduction` — forces `debug=false` in production |
| **API exceptions** | Normalized JSON for 401/403/404/422/429/500 in `bootstrap/app.php` |
| **Health check** | `GET /health` (DB probe, throttle 60/min) + Laravel `/up` |
| **Homepage cache** | Product IDs cached 120s, re-hydrated with eager loading |
| **API filters** | `tests/Feature/Api/ProductFilterTest.php` — featured, price, tag, in_stock |

Pairs with Flutter `game` branch `c34809b` (filters, banned accounts, network security).

---

## Admin & security

| Change | Details |
|--------|---------|
| **Panel URL** | Filament lives at **`/parrot`** (not `/admin`). |
| **Legacy `/admin`** | `GET/POST /admin` and `/admin/*` → **404** (no redirect to `/parrot`). |
| **Customer vs staff** | `EnsureFilamentPanelAccess` middleware logs out storefront customers who hit `/parrot` and sends them to staff login with a flash message (avoids opaque 403). |
| **Team & accounts** | Super admins create customers/staff at `/parrot/users`; ban abusive accounts (storefront + API blocked). |
| **Admin CRUD tests** | `tests/Feature/AdminPanelCrudTest.php`, `AdminSecurityTest.php`, `UserBanTest.php` — panel smoke, permissions, `/admin` 404. |
| **Dashboard charts** | Revenue widgets capped at ~260px height (no full-width aspect-ratio stretch). |
| **Staff repair** | `php artisan admin:repair-staff --email=admin@nepalshop.test` after upgrades if `/parrot` returns 403. |

Test: `tests/Feature/SecurityTest.php` → `test_customer_session_is_redirected_to_admin_login_instead_of_403`.

---

## HTMX catalog — in stock filter

The sidebar “In stock only” control is a `<button data-filter-stock-toggle>` **outside** the price filter form.

1. Click builds URL from current query string (toggle `in_stock=1`).
2. `htmx.ajax('GET', url, { target: '#shop-catalog', push: true })`.
3. Server returns `shop/partials/catalog-body` with `data-in-stock="0|1"`.
4. `syncShopFilterHighlights()` reads `#shop-catalog` dataset — not the browser URL alone.

See [COMPONENT-GUIDE.md](../getting-started/COMPONENT-GUIDE.md#in-stock-filter-game-branch).

---

## Scroll freeze fix

Symptom: page stops scrolling / feels stuck until a full reload.

| Cause | Fix |
|-------|-----|
| Cart HTMX swap injects `cart-drawer-root` (`fixed inset-0`) before JS opens it | `.cart-drawer-root` uses `pointer-events: none` until `.is-opening` / `.is-open` |
| `overflow-hidden` / `overflow-y-hidden` left on `<body>` after popup, filter drawer, or cart | `page-scroll-lock.js` clears locks on bfcache `pageshow`; **Escape** closes cart + unlocks |
| Ghost cart HTML locks scroll (`cart-drawer-open` before `.is-open`) | Layout afterSwap removed; scroll lock only in `cart-effects` + 2.5s watchdog |
| Home particle canvas doing heavy work every frame | Dots only (no O(n²) links); pauses when tab hidden or idle 10s |
| Infinite CSS animations while idle | `body.storefront-idle` pauses mesh, ticker, hero ken-burns, scanlines |
| Hero carousel timers stack after laptop sleep | `visibilitychange` pauses autoplay; stuck `animating` flag reset on wake |
| Cart badge HTMX poll every 60s while tab hidden | Only polls when `document.visibilityState === 'visible'` |

**Quick recovery in browser console** (if it happens before deploy):

```javascript
document.body.classList.remove('cart-drawer-open', 'overflow-hidden', 'overflow-y-hidden');
document.getElementById('cart-sidebar').innerHTML = '';
```

After pulling `game` on the server: `npm ci && npm run build && php artisan view:clear`, then hard-refresh.

---

## Deploy notes (Coolify)

**Live:** [https://ecom.codenepal.xyz](https://ecom.codenepal.xyz) — Coolify rebuilds Docker Compose on GitHub push. Assets are built in the Dockerfile (`npm run build`); you do not run Vite on the VPS.

1. Push `game` to GitHub → Coolify Redeploy (or wait for auto-deploy).
2. Keep Coolify Environment in production mode with Redis — verified block in [deployment-dokploy.md](../deployment/deployment-dokploy.md#coolify-mandatory-environment-ecomcodenepalxyz).
3. After env edits, always **Redeploy** — changing Coolify variables alone does not restart Laravel.
4. Confirm: `curl -s https://ecom.codenepal.xyz/health` → `"env":"production"`.
5. Queue worker runs inside the `app` container when `QUEUE_CONNECTION=redis` (needed for order emails / FCM). Do not leave `QUEUE_CONNECTION=sync` in production.

cPanel/shared hosting: still run `npm run build` and `php artisan view:clear` after zip deploys — see [deployment-cpanel.md](../deployment/deployment-cpanel.md).

---

## Related

- [gaming-storefront.md](gaming-storefront.md) — demo seed & quick start
- [deployment-dokploy.md](../deployment/deployment-dokploy.md) — Coolify / Dokploy Docker env
- [KNOWN-ISSUES.md](../getting-started/KNOWN-ISSUES.md)
- [admin-guide.md](../admin/admin-guide.md)

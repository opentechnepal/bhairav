# Known issues & gaps

Open problems as of 2026-06-30. Check this before spending hours debugging something already documented.

---

## Web storefront

| Issue | Symptom | Likely cause / file | Status |
|-------|---------|---------------------|--------|
| Add to cart disabled | Button says “Add to cart” but click does nothing | Fixed in `components/button.blade.php` (`:disabled="false"` bug). **Deploy to production.** | Fixed locally |
| Shop filters not clickable | Category names did nothing when HTMX failed | Fixed: real `<a href>` links + HTMX in `shop/partials/filters-panel.blade.php` | Fixed locally |
| Shop filter sidebar active state | After HTMX filter, sidebar highlight out of sync | Fixed: `syncShopFilterHighlights()` + instant click sync in `shop/index.blade.php` | Fixed on `game` |
| Catalog page title lag | H1 updated after HTMX swap only | Fixed: immediate update on category click + `data-title` confirm on swap | Fixed on `game` |
| Duplicate header search on `/products` | Two search fields visible | Fixed: header search hidden on `products.index` | Fixed on `game` |
| Price filter UI | Overlapping native range inputs | Fixed: custom dual-handle slider in `price-range-filter.js` | Fixed on `game` |
| Checkout districts empty | District dropdown blank until province selected | Fixed: default address pre-fill + province change on load in `checkout/address.blade.php` | Fixed locally |
| Cart drawer (header) | HTMX drawer partially broken | Fixed: header opens drawer via HTMX; drawer no longer depends on Alpine after swap | Fixed locally |
| Price filter | Requires JavaScript for slider UI | URL params `?min_price=&max_price=` still work without JS | By design |
| In stock checkbox | Could not toggle off without refresh | Fixed: `data-in-stock` on catalog + `htmx.ajax` handler in `shop/index.blade.php` | Fixed on `game` |
| Customer opens `/parrot` while logged in as shopper | Opaque 403 | Fixed: `EnsureFilamentPanelAccess` → logout + redirect to staff login | Fixed on `game` |
| Page freezes / can't scroll until reload | Ghost cart: `cart-drawer-open` set when sidebar had HTML but drawer never `.is-open`; O(n²) particles + idle CSS animations | Fixed: scroll lock only after `.is-open`, 2.5s watchdog, dots-only particles, `storefront-idle` pauses CSS | Fixed on `game` |

---

## Production deploy

| Issue | Action |
|-------|--------|
| Old code on ingcokathmandu.com | Upload latest zip; run migrate + cache commands — see [deployment/deployment-cpanel.md](../deployment/deployment-cpanel.md) |
| `Route [checkout.address.store] not defined` | Fixed in `routes/web.php` — run `php artisan route:clear && php artisan route:cache` on server |
| SQLite left in `.env` | Must be `DB_CONNECTION=mysql` on cPanel |

---

## Mobile (Flutter)

| Issue | Notes | Status |
|-------|-------|--------|
| Store mode not respected | Admin “catalog only” hides cart on **web** only; app still shows cart/checkout | Open |
| Product filters in app | Filter sheet + query params on `game` branch (`c34809b`) | Fixed on `game` |
| Guest cart on production | Needs latest API deployed (`X-Device-Id` header) | Deploy-dependent |
| Partial l10n | 7+ screens still hardcoded English — see mobile `lib/CHANGES.md` | Open |
| Release APK signing | Debug keystore used for release builds | Open |

See [mobile/flutter-integration.md](../mobile/flutter-integration.md).

---

## Security hardening (S1–S10)

| Item | Status |
|------|--------|
| Debug guard, API exceptions, health check, Sanctum, uploads | Done on `game` (`102ecea`) |
| Mass-assignment `#[Fillable]` migration | Open — 1/32 models |
| `.htaccess` HTTPS/Gzip/api no-store | Open |

Tracker: repo root `security-hardening-task.md` (workspace) or [security/security.md](../security/security.md).

---

## Missing features (not bugs — future work)

- Product reviews on web storefront
- Wishlist
- Customer order tracking page (beyond account orders list)
- Email/SMS order status for all gateways
- Automated backup runbook on cPanel

---

## CI / quality

GitHub Actions (`.github/workflows/ci.yml`) runs on push/PR to `main`/`master`:

- `npm ci && npm run build`
- `./vendor/bin/pint --test`
- `./vendor/bin/phpstan analyse` (level 5 + committed baseline; serial)
- `php artisan test`

The PHPStan baseline (`phpstan-baseline.neon`) holds pre-existing findings only.
Never regenerate it to silence a new error; when touching a file, fix and remove
its baseline entries (ratchet down). See [BRAND-UI.md](../BRAND-UI.md#static-analysis-baseline).

---

## When you fix something

1. Remove or update the row in this file.
2. Add or update a PHPUnit test if the fix is easy to automate.
3. Note deploy steps if production needs a migration or cache clear.

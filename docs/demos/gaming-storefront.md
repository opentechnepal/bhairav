# Gaming demo storefront

This **web repo** ships with a gaming-themed demo shop: **Nepal Game Zone**. It is meant as a polished reference storefront — not tied to the optional Flutter mobile client ([nepal_shop_app](https://github.com/opentechnepal/nepal_shop_app)).

## What you get out of the box

| Area | Details |
|------|---------|
| Brand | Nepal Game Zone — purple/cyan palette, dark mode default, animated mesh background |
| Categories | PC Games, Console Games, Gaming Gear, Merch & Collectibles, Gift Cards |
| Catalog | Seeded titles (Steam keys, PS5/Switch discs, controllers, headsets, Steam wallet cards) |
| Media | Demo product art, hero slides, and homepage popup ad installed on `db:seed` via `DemoMediaInstaller` |
| Storefront UI | Gaming section titles, category tiles, deals ticker, particles, toasts, fly-to-cart, mobile 2-col grids, sale badges |
| Dark mode | Default dark; toggle in header (`shop-theme` in localStorage) |
| Admin | Filament panel at `/parrot` only (`/admin` → 404) — see [admin-guide.md](../admin/admin-guide.md) |
| **`game` branch** | Extra polish & fixes — see [game-branch.md](game-branch.md) |

## Quick start (gaming demo)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve --port=8001
```

Ensure `.env` has `SHOP_DEFAULT_SLUG=default` (matches the seeded shop row).

| URL | Purpose |
|-----|---------|
| http://127.0.0.1:8001 | Storefront |
| http://127.0.0.1:8001/parrot | Admin login |

Demo logins: `admin@nepalshop.test` / `password` (staff), `customer@nepalshop.test` / `password` (customer). Change before production.

**Homepage popup:** seeded as “Weekend sale” (manage under **Catalog → Popup ads** in `/parrot`). Shows once per visitor until the seen cookie expires (default 7 days). Test in incognito or clear cookie `popup_ad_seen_*`.

Already seeded without a popup? Re-run media install:

```bash
php artisan shop:install-demo-media
```

(`storage:link` only needed once — ignore “link already exists”.)

## Rebrand for your own shop

1. Filament → **Shops** → edit name, colors, logo, footer, social links.
2. Replace products/categories or keep structure and swap copy.
3. Set `SHOP_DEFAULT_SLUG` in `.env` to your shop slug.
4. Toggle payment gateways (eSewa, Khalti, COD) under shop settings.

The platform stays white-label — the gaming theme is demo seed data and CSS, not hard-coded business logic.

## Related

- [README — Gaming demo](../../README.md#gaming-demo-storefront)
- [Production checklist](../deployment/production-checklist.md)
- Flutter app (separate repo): [opentechnepal/nepal_shop_app](https://github.com/opentechnepal/nepal_shop_app)

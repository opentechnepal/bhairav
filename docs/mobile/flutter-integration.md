# Flutter mobile app — integration status

Last updated: 2026-06-10

The Android Flutter client is a **separate repository**:

https://github.com/opentechnepal/nepal_shop_app

Local path (sibling folder): `../nepal_shop_app/nepal_shop_app/`

See that project's `docs/overview.md`, `docs/reference/api-contract.md`, `docs/changelog.md`, and `lib/CHANGES.md` for run instructions and known gaps.

## Branches

| Branch | Web API (example) | Flutter env |
|--------|-------------------|-------------|
| `main` | https://ingcokathmandu.com/api/v1 | `env.nepalshop.production.example.json` |
| `game` | https://ecom.codenepal.xyz/api/v1 | `env.game.production.json` |

Both branches are pushed to GitHub as of 2026-06-10 (`game`: backend `102ecea`, mobile `c34809b`).

## What works today

| Area | Status |
|------|--------|
| Sanctum auth (login, register, Google, OTP reset, email verify) | OK |
| Guest cart (`X-Device-Id`) + merge on login | OK |
| Product catalog, filters, images, add-to-cart | OK |
| Cart UI, coupons, checkout, orders, FCM devices | OK |
| Token refresh on 401 + background rotation before expiry | OK |
| Banned account handling (403 → logout) | OK (`game` branch) |
| Profile update, password change, account delete | OK (`game` branch) |
| Dynamic theme from `GET /settings/public` (fallback `GET /shop`) | OK |
| Production API `https://ingcokathmandu.com/api/v1` | Deploy latest API for guest cart + settings |

Local dev: `flutter run --dart-define-from-file=env.local.json` with Laravel on port **8001**.

## Store mode — not implemented on mobile (deferred)

Admin **Settings → Store → Store mode** controls the **web** storefront only today:

| Mode | Web | Flutter app | Mobile API |
|------|-----|-------------|------------|
| **Full online store** | Cart + checkout | Full cart/checkout UI | Cart + checkout routes open |
| **Catalog / showcase** | Cart/checkout hidden; WhatsApp inquiry | Still shows cart, add-to-cart, checkout | Cart/checkout **not** blocked |

Related admin toggles also **web-only** for now: **Show prices**, **WhatsApp for inquiries**.

`GET /settings/public` returns branding only (`storeName`, colors, logo) — **no** `storeMode` field yet.

**Planned (not scheduled):** expose `storeMode`, `showPrices`, `inquiryWhatsapp` on the public settings API; optionally guard cart/checkout API when mode is `catalog_only`; hide cart tab and add-to-cart in Flutter when catalog mode is active.

## Deploy checklist for mobile

1. Run migrations on production (`php artisan migrate --force`).
2. Set `SANCTUM_STATEFUL_DOMAINS`, `SANCTUM_TOKEN_EXPIRATION`, guest cart middleware (`api.cart`).
3. Ensure `GET /api/v1/settings/public` returns 200 (not 404).
4. Rebuild Flutter APK after API deploy if response shapes changed.

## Tests

Flutter: `flutter test` (25+ test files) in the mobile project directory. Integration tests skip gracefully when API is offline.

Laravel API: `php artisan test --filter=Api` (requires SQLite/PDO in CI/dev).

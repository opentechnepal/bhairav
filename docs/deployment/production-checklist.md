# Production checklist

Concise deploy + security steps for Nepal Shop. Use with [deployment-cpanel.md](deployment-cpanel.md) (shared hosting), [deployment-dokploy.md](deployment-dokploy.md) (Coolify/Dokploy Docker), or [deployment.md](deployment.md) (VPS/nginx).

Last updated: 2026-07-15

**Live sites:**
- **cPanel:** [https://ingcokathmandu.com](https://ingcokathmandu.com) — API `https://ingcokathmandu.com/api/v1`
- **Coolify gaming demo:** [https://ecom.codenepal.xyz](https://ecom.codenepal.xyz) — Docker Compose + Redis (`game` branch)

## Before go-live

| Step | Action |
|------|--------|
| Tests | `PHP_INI_SCAN_DIR="$(pwd)/.php-conf" ./vendor/bin/phpunit` or `php artisan test` |
| Audits | `composer audit`, `npm audit` |
| Env | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…` (no trailing slash). Confirm with `GET /health` → `"env":"production"` |
| Coolify/Docker Redis | `CACHE_STORE=redis`, `CACHE_LIMITER_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, `REDIS_CLIENT=predis`, `REDIS_HOST=redis` — see [deployment-dokploy.md](deployment-dokploy.md) |
| Database | `DB_CONNECTION=mysql` — Coolify: `DB_HOST=mysql`; cPanel: host credentials — never leave `sqlite` |
| Shop | `SHOP_DEFAULT_SLUG` matches `shops.slug` in DB (`default` for seeded Nepal Game Zone; single-shop installs fall back to the first active shop if slug missing) |
| Notifications | `php artisan migrate` creates `notifications` table for admin bell alerts |
| Manual payments | `shop_manual_payment_methods` migration — QR/bank/eSewa/Khalti methods in admin |
| Sanctum | `SANCTUM_STATEFUL_DOMAINS=your-domain.com` (hostname only, no scheme) — e.g. `ecom.codenepal.xyz` or `ingcokathmandu.com` |
| Mail | Real SMTP (`MAIL_MAILER=smtp`, host, TLS, `MAIL_FROM_ADDRESS`) |
| Payments | Live `ESEWA_*` / `KHALTI_*`, `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false` |
| Proxy | `TRUSTED_PROXIES=*` (or specific IPs) behind TLS terminator |
| Session | `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=strict`; optional `SESSION_ENCRYPT=true` |
| Sanctum expiry | `SANCTUM_TOKEN_EXPIRATION=43200` (minutes) — returned as `expires_at` in auth responses |
| Auth migrations | Run `php artisan migrate --force` (includes `login_attempts`, OTP tables) |
| Catalog migrations | `extend_product_catalog`, `create_coupons_and_extend_carts` |
| Tax (optional) | `SHOP_TAX_RATE=0` (decimal, e.g. `0.13` for 13%) |
| Mail | Required for OTP password reset and email verification emails |
| Firebase push | Upload service account JSON to `storage/app/firebase-credentials.json`; set `FIREBASE_CREDENTIALS` and `FIREBASE_PROJECT_ID` in `.env` before testing push (see [deployment.md](deployment.md) § Firebase) |
| Secrets | Never commit `.env`; change seeded `admin@nepalshop.test` and `customer@nepalshop.test` passwords |

## Deploy commands (production PHP)

Use the **system** `php` binary in cPanel Terminal — not a test-only `PHP_INI_SCAN_DIR` override:

```bash
cd ~/ingcokathmandu.com
php artisan migrate --force
php artisan admin:sync-permissions
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

First install may also run `php artisan db:seed --force` once, then change the seeded admin password.

### White-label migration

Ensure migration `2026_06_04_100000_add_white_label_shop_features` has run (`php artisan migrate:status`). It adds store modes, content pages, popup ads, and related columns.

### Filament Shield (after new admin resources)

```bash
php artisan shield:generate --all --panel=admin --no-interaction
php artisan db:seed --class=ShieldRolesSeeder
```

## Post-deploy smoke

- `GET /up` → 200
- Storefront loads; `SHOP_DEFAULT_SLUG` resolves the shop
- `GET /sitemap.xml` and `/robots.txt` valid
- `/parrot` login; uploads work when `APP_URL` matches browser URL
- API: `POST /api/v1/auth/login` as customer → `GET /api/v1/orders/{order_number}` returns 200 for own orders (verified email required; `uuid` also works)
- Queue worker running if using database/redis queue (`php artisan queue:work`) — order emails and FCM listeners are queued
- API: unverified user → `POST /api/v1/checkout` returns 403 with email verification message
- API: `POST /api/v1/auth/forgot-password` → `verify-otp` → `reset-password` OTP flow works with mail configured
- API JSON: product `stock_quantity`, cart summary `item_count`/`subtotal`/`total`, order item `quantity` are numeric
- API cart: guest `GET /cart` with `X-Device-Id` returns 200; authenticated `POST /cart/items` returns full summary
- Storefront: cart drawer opens from header; `GET /products` HTMX filters work
- Register payment webhooks (see [features/payments.md](../features/payments.md))
- Optional FCM: `php artisan firebase:test-push customer@nepalshop.test` after credentials + device token registered
- HTTPS responses include `Strict-Transport-Security` (production + secure request)
- Flutter release APK built with `API_BASE_URL=https://ingcokathmandu.com/api/v1` (see Flutter `docs/setup.md`)

## Security (summary)

Full detail: [security/security.md](../security/security.md).

- HTTPS everywhere; force TLS at host or `.htaccess`
- CSRF on web forms; webhook paths exempt only for payment providers
- Rate limits on API auth, webhooks, marketing unsubscribe
- Admin at `/parrot` only; `APP_DEBUG=false` hides stack traces
- Catalog mode hides checkout; custom domain via shop `domain` field

## cPanel operator notes

- Re-run `php artisan migrate --force` and the three `*:cache` commands after each zip update
- Keep `.env` outside `public_html`
- See [deployment-cpanel.md](deployment-cpanel.md) §5–8 for layout, permissions, and troubleshooting

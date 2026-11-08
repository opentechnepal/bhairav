# Deployment

| Target | Guide |
|--------|--------|
| **Hetzner VPS + Dokploy (Docker)** | **[deployment-dokploy.md](deployment-dokploy.md)** — recommended for VPS |
| **Shared hosting / cPanel** | **[deployment-cpanel.md](deployment-cpanel.md)** — live at [ingcokathmandu.com](https://ingcokathmandu.com) |
| **nginx VPS (manual)** | This file + [`deploy/nginx.conf.example`](../deploy/nginx.conf.example) |

**Production API:** `https://ingcokathmandu.com/api/v1` (Flutter `env.production.json`).

## Pre-launch checklist

See **[production-checklist.md](production-checklist.md)** for a one-page summary. Run before pointing production traffic at the app:

1. **Tests and audits**
   - `export PHP_INI_SCAN_DIR="/etc/php/conf.d:$(pwd)/.php-conf"` (or project `.php-conf` only in CI)
   - `php artisan test`
   - `composer audit`
   - `npm audit` (review; fix or accept documented risks)

2. **Environment**
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain.com` (no trailing slash)
   - `DB_CONNECTION=mysql` on cPanel/shared hosting — never leave `sqlite` from local dev
   - Production payment keys (`ESEWA_*`, `KHALTI_*` with `environment=live`)
   - `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false`
   - `SESSION_SECURE_COOKIE=true` (and optionally `SESSION_ENCRYPT=true`)
   - `TRUSTED_PROXIES=*` (or specific proxy IPs) when behind nginx/Cloudflare/cPanel TLS
   - `SANCTUM_STATEFUL_DOMAINS=your-domain.com` (hostname only) for SPA/cookie auth on the same host
   - Real `MAIL_*` for transactional email (`MAIL_FROM_NAME` is used as the sender name). The app sends branded mail for password reset, welcome on register, order confirmation at checkout, and order status updates (paid, shipped, delivered, cancelled, and related statuses) to `customer_email` on the order.
   - `GOOGLE_*` OAuth credentials with production redirect URI

3. **Deploy commands**

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. **Webhooks** — Register with payment providers:
   - `https://your-domain.com/payments/esewa/webhook`
   - `https://your-domain.com/payments/khalti/webhook`

5. **Post-deploy smoke**
   - `GET /up` → 200
   - `GET /robots.txt` → sitemap URL uses `APP_URL`
   - `GET /sitemap.xml` → valid XML
   - Storefront: browse products, guest cart, register, COD checkout, view order
   - API: login as `customer@nepalshop.test`, `GET /api/v1/orders/{order_number}` → 200 for own order (not 403)
   - API JSON types: `stock`, `product_id`, `quantity` are JSON numbers in product/cart/order resources
   - Admin: `/parrot` login (`admin@nepalshop.test`), update a product; change seeded passwords in production
   - HTTPS: confirm `Strict-Transport-Security` header on responses

6. **Queue worker** — Optional today (no queued app jobs yet). Use Supervisor when you add `ShouldQueue` jobs. See [Process manager](#process-manager) below.

Example nginx config: [`deploy/nginx.conf.example`](../deploy/nginx.conf.example).

## Environment

Copy `.env.example` to `.env` and set production values: `APP_URL`, database, payment keys, Google OAuth, `SANCTUM_TOKEN_EXPIRATION`.

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Process manager

- `php artisan serve` is for development only; use PHP-FPM/nginx or Laravel Octane in production.
- Run queue workers under Supervisor so they survive SSH disconnect:

```ini
[program:nepal-shop-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/nepal-shop/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/nepal-shop/storage/logs/worker.log
```

## Firebase (FCM)

1. Create a Firebase project at [Firebase](https://firebase.google.com/).
2. Download service account JSON → `storage/app/firebase-credentials.json` (not committed).
3. Set `FIREBASE_CREDENTIALS` and `FIREBASE_PROJECT_ID` in `.env`.
4. Install FCM SDK: `composer require kreait/firebase-php` (push no-ops if package or credentials are missing).

Push is skipped automatically when credentials are missing (local dev). When configured, test with:

```bash
php artisan firebase:test-push customer@nepalshop.test
```

The user must have registered a device via `POST /api/v1/devices` first.

## Backups and storage

- Schedule database backups (e.g. `spatie/laravel-backup` or host snapshots).
- For production product images on VPS, use S3-compatible object storage and set `FILESYSTEM_DISK=s3` when scaling beyond a single server.

## Webhooks

Register publicly reachable URLs:

- `https://your-domain/payments/esewa/webhook`
- `https://your-domain/payments/khalti/webhook`

`GET /robots.txt` is served dynamically and uses `APP_URL` for the sitemap line.

## HTTPS

Required for production HSTS header and secure cookies. Set `APP_URL` to `https://...`.

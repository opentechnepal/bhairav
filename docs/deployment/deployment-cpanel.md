# cPanel deployment (zip upload)

Use this when you upload a **zip** via cPanel File Manager (no SSH or Git on the server).

**Live example:** [https://ingcokathmandu.com](https://ingcokathmandu.com) — app extracted to `~/ingcokathmandu.com`, API at `https://ingcokathmandu.com/api/v1`.

## 1. Build the zip on your computer

From the project root:

```bash
chmod +x scripts/prepare-cpanel-zip.sh
./scripts/prepare-cpanel-zip.sh
```

This will:

- Run `composer install --no-dev` (includes `vendor/`)
- Run `npm ci && npm run build` (includes `public/build/`)
- Create `dist/nepalshop-cpanel-YYYYMMDD-HHMM.zip` (or `.tar.gz` if `zip` is not installed)

Requirements: PHP 8.3+, Composer, Node.js, `zip` CLI.

## 2. cPanel prerequisites

| Item | cPanel location |
|------|-----------------|
| PHP **8.3+** | MultiPHP Manager → 8.3 |
| Extensions | `intl`, `gd`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl` |
| MySQL database | MySQL® Databases → create DB + user + privileges |
| Domain | Assign the domain or subdomain you will use |

## 3. Choose a layout

### Layout A — Change document root (best if available)

1. Extract the zip to e.g. `/home/username/ingcokathmandu.com/` (not inside `public_html`). Production uses `~/ingcokathmandu.com`.
2. cPanel → **Domains** → your domain → **Document root** → set to:
   ```
   /home/username/ingcokathmandu.com/public
   ```
3. No changes to `index.php` needed.

### Layout B — FTP/File Manager only opens `public_html` (common)

1. Extract the zip to `/home/username/ingcokathmandu.com/` (sibling to `public_html`, via File Manager “Up” one level).
2. Copy from the zip `deploy/cpanel/public_html/` into `public_html/`:
   - `index.php`
   - `.htaccess`
3. If the app folder is not named `nepalshop`, edit `public_html/index.php` and set `$laravelFolder`.
4. Copy **contents** of `nepalshop/public/` into `public_html/` as well (`build/`, `images/`, `favicon.ico`, etc.) — or symlink if your host allows.

**Never** put `.env`, `app/`, or `vendor/` inside `public_html` where they can be downloaded.

## 4. Configure `.env` on the server

1. In `~/ingcokathmandu.com/` (or your app folder), copy `deploy/cpanel/env.production.template` to `.env` (or copy `.env.example` and edit).
2. Set at minimum:
   - `APP_KEY` — run `php artisan key:generate` in Terminal, or paste a key from local
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://ingcokathmandu.com` (no trailing slash)
   - `DB_CONNECTION=mysql` — **required** on cPanel (do not leave `sqlite` from local dev)
   - `DB_*` — cPanel MySQL credentials (host is usually `localhost`)
   - `SHOP_DEFAULT_SLUG=default` (must match your shop row in the database)
   - `TRUSTED_PROXIES=*` when the host terminates TLS in front of PHP
   - `SANCTUM_STATEFUL_DOMAINS=ingcokathmandu.com` (hostname only, no `https://`)
   - `MAIL_*` — real SMTP (not `log`) for order and campaign email
3. Production flags are already in the template: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, etc.

## 5. Post-upload commands (cPanel Terminal)

Use the **system** `php` from cPanel (MultiPHP), not a local test `PHP_INI_SCAN_DIR` override. Migrations and caches must run against production MySQL.

```bash
cd ~/ingcokathmandu.com

php artisan key:generate   # only if APP_KEY is empty
php artisan migrate --force
php artisan db:seed --force   # optional: first install only (admin user, default shop)
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Post-deploy checklist

| Item | Notes |
|------|--------|
| `APP_ENV=production`, `APP_DEBUG=false` | In `.env` or `deploy/cpanel/env.production.template` |
| `APP_URL` | Full `https://` URL matching the browser |
| `SHOP_DEFAULT_SLUG` | Must match `shops.slug` (e.g. `default`) |
| Migration `2026_06_04_100000_add_white_label_shop_features` | Run via `migrate --force`; adds store modes, `shop_pages`, popup ads |
| `php artisan storage:link` | Public disk for logos, QR, hero images |
| `config:cache`, `route:cache`, `view:cache` | Required in production after `.env` is final |
| Real SMTP | `MAIL_MAILER=smtp`, host, TLS, `MAIL_FROM_ADDRESS` for orders and marketing |
| Filament Shield | After first deploy with marketing resources: `php artisan shield:generate --all --panel=admin --no-interaction` then `php artisan db:seed --class=ShieldRolesSeeder` |
| Payment webhooks | Register URLs from [deployment.md](deployment.md) |
| Admin password | Change seeded `admin@nepalshop.test` immediately |

Verify migrations: `php artisan migrate:status`

Full security steps: [security/security.md](../security/security.md) and [production-checklist.md](production-checklist.md).

Set permissions if uploads or logs fail:

```bash
chmod -R ug+rwx storage bootstrap/cache
```

## 6. Cron (optional)

If you use the database queue later:

```bash
* * * * * cd /home/username/nepalshop && php artisan schedule:run >> /dev/null 2>&1
```

## 7. Smoke test

- `https://ingcokathmandu.com/` — storefront
- `https://ingcokathmandu.com/up` — health check (200)
- `https://ingcokathmandu.com/parrot` — Filament login
- `https://ingcokathmandu.com/api/v1/shop` — JSON branding (no auth)
- API login + order detail (customer must see own order, not 403):

```bash
TOKEN=$(curl -s -X POST https://ingcokathmandu.com/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"customer@nepalshop.test","password":"password"}' | jq -r '.data.token')
curl -s -H "Authorization: Bearer $TOKEN" https://ingcokathmandu.com/api/v1/orders | jq .
```

- Product/cart JSON should return numeric `stock`, `product_id`, and `quantity` (not strings) after the API resource casts shipped in production.
- Register payment webhooks (see [deployment.md](deployment.md))

Default seeded accounts (if you ran `db:seed`): `admin@nepalshop.test` / `password` (Filament), `customer@nepalshop.test` / `password` (mobile app) — **change immediately** in production.

## 8. Updating later

1. Run `./scripts/prepare-cpanel-zip.sh` again locally.
2. Upload and extract over `nepalshop/` (keep `.env` on the server).
3. In Terminal:

```bash
cd ~/ingcokathmandu.com
php artisan migrate --force
php artisan admin:sync-permissions
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Important:** After any update that adds admin sidebar items (Team & accounts, CRM, Payments tab, etc.), run `php artisan admin:sync-permissions`. Without it, Filament Shield hides new pages from non–super-admin roles, and older production databases may be missing the new permission rows entirely.

## Troubleshooting

| Problem | Fix |
|---------|-----|
| 500 error | Check `storage/logs/laravel.log`; fix permissions on `storage/` and `bootstrap/cache/` |
| 404 on all pages | Document root must be `public` (Layout A) or `public_html` must use Layout B `index.php` |
| CSS/JS missing | Ensure `public/build/` exists in the zip; re-run prepare script |
| Product images 404 (`/storage/products/...`) | Run `php artisan storage:link` in the app folder. The zip now includes `public/storage` → `../storage/app/public`. If you use Layout B (`public_html`), copy or symlink `storage` into `public_html` too. After deploy, open a product image URL directly — it should return **200**, not a Laravel 404 page. |
| “No application encryption key” | `php artisan key:generate` |
| Site-wide 404 (minimal Laravel page) | Set `SHOP_DEFAULT_SLUG` to match `shops.slug`, or rely on single-shop auto-detection (first active shop) |
| Admin upload stuck | `APP_URL` must match the URL in the browser (https + correct host) |
| API order detail 403 for owner | Ensure `DB_CONNECTION=mysql` and latest code (`Order::belongsToUser()` uses integer comparison) |
| Flutter cart/type errors | API resources cast `stock`, `product_id`, `quantity` to int; redeploy zip if responses are still strings |

See also [deployment.md](deployment.md) for nginx/VPS and security checklist.

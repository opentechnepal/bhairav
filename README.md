# Bhairav Pet Products

Pet care website and online store for **Bhairav Pet Products**, Kathmandu, Nepal.

Public website for a Nepal-based pet care business: vet clinic, boarding, training,
puppies (enquiry only) and a pet supplies shop with cart, checkout and online payments.

Server-rendered Blade. No SPA, no Inertia, no Vue/React.

| | |
|---|---|
| **Storefront** | `/` |
| **Admin panel** | `/admin` (Filament) |
| **API for the mobile app** | `/api/v1` (Sanctum) |
| **Health check** | `/health` |

## Stack

- **Laravel 13** on PHP 8.3+, Blade + HTMX + Alpine + Tailwind
- **Filament v4** admin at `/admin`, role-based access (Filament Shield / Spatie permissions)
- **MySQL / MariaDB**; Redis optional in production (cache, session, queue)
- **Payments**: eSewa, Khalti, cash on delivery, bank transfer, manual proof
- **Media**: local `storage/app/public`, served through the public symlink
- **Search**: MySQL FULLTEXT via `ProductSearchService` — no Meilisearch
- **Queue**: `database` driver by default, cron-friendly: `php artisan queue:work --stop-when-empty`

Runs on cPanel shared hosting: no Node process is required at runtime. Front-end assets
are built once at deploy time (`npm run build`) into `public/build`.

## Brand

| Token | Value | Use |
|---|---|---|
| Crimson | `#C8102E` | primary actions, links, brand fills |
| Charcoal | `#1D1D1D` | header/footer bands, dark surfaces |
| Brass | `#B8862F` | small accents, badges |
| Ivory | `#FBF8F5` | page background (light theme) |

Assets in `public/images/`:

- `bhairav-mark.svg` — crest only. Favicon, app icon, small spaces.
- `bhairav-logo.svg` — stacked lockup. Email header, OG image, auth screens.

The palette lives on the `Shop` record (`primary_color`, `secondary_color`,
`accent_color`) and is exposed as CSS variables, so colours can be changed from the
admin panel without a deploy.

## Setup

```bash
composer install
cp .env.example .env           # set DB credentials
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve --port=8001
```

Seeded accounts (change before production):

| Role | Email | Password |
|---|---|---|
| Admin | `admin@bhairav.test` | `password` |
| Customer | `customer@bhairav.test` | `password` |
| Marketing | `marketing@bhairav.test` | `password` |

## Business modes

`Shop::store_mode` decides what the storefront does:

- **`full_store`** — cart and checkout (pet supplies).
- **`catalog_only`** — browse-only, enquiry via WhatsApp (puppies, live animals, services).

The header, footer and product pages adapt to the mode, so both behaviours ship from
one install.

## Production notes

Set in `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`,
`SESSION_SECURE_COOKIE=true`, `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false`, and real
eSewa/Khalti credentials. Behind a reverse proxy, set `TRUSTED_PROXIES`.

Deploy:

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
npm ci && npm run build
```

Then schedule the queue worker through cron:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

## Tests

```bash
php artisan test                  # full suite
./vendor/bin/pint --test          # code style
./vendor/bin/phpstan analyse      # static analysis
```

## Mobile app

The Flutter client is a separate repository and consumes `/api/v1`. Branding (name,
logo, colours) is pulled from `GET /api/v1/shop`, so a new build only needs the API
base URL.

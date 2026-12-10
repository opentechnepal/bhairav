# Deploy Nepal Shop on Hetzner VPS with Dokploy

This guide deploys the **Laravel backend** (`nepal-shop`) using Docker Compose on a VPS where **Dokploy** is already installed.

The **Flutter Android app** is not hosted on the server — it is built separately and points at `https://your-domain.com/api/v1`.

---

## What gets deployed

| Component | How |
|-----------|-----|
| Web storefront | Laravel (`/`) |
| Admin panel | Filament (`/parrot`) |
| Mobile API | Laravel (`/api/v1`) |
| Database | MySQL 8 (bundled in `docker-compose.yml`) |
| Cache / sessions / queues | Redis 7 (bundled in `docker-compose.yml`) |
| Uploads | Docker volume `app_storage` |
| SSL | Dokploy / Traefik (Let’s Encrypt) |

---

## Files added for Docker

```
nepal-shop/
├── Dockerfile
├── docker-compose.yml
├── .dockerignore
└── deploy/docker/
    ├── nginx.conf
    ├── supervisord.conf
    ├── entrypoint.sh
    ├── wait-for-db.sh
    ├── wait-for-redis.sh
    ├── php-opcache.ini
    └── env.production.template
```

---

## Prerequisites

1. **Hetzner VPS** — CX32 (4 vCPU / 8 GB RAM) recommended; CX22 minimum
2. **Dokploy** installed and reachable (e.g. `https://dokploy.yourdomain.com`)
3. **Domain** — e.g. `shop.yourdomain.com` → A record → VPS IP
4. **Git repo** — push `nepal-shop` to GitHub/GitLab
5. **Secrets ready** — payment keys, SMTP, Google OAuth, Firebase JSON

---

## Step 1 — Push code to Git

From your machine:

```bash
cd /path/to/Nepal_shop_project/nepal-shop
git init   # if not already a repo
git add Dockerfile docker-compose.yml .dockerignore deploy/docker docs/deployment/deployment-dokploy.md
git add .   # or add full project
git commit -m "Add Dokploy Docker deployment"
git remote add origin git@github.com:YOUR_USER/nepal-shop.git
git push -u origin main
```

---

## Step 2 — Generate `APP_KEY`

On your laptop (or any PHP machine):

```bash
cd nepal-shop
php artisan key:generate --show
```

Copy the `base64:...` value — you will paste it into Dokploy env.

---

## Step 3 — Create project in Dokploy

1. Open **Dokploy** dashboard
2. **Projects** → **Create project** → name: `nepal-shop`
3. **Add service** → **Compose**
4. Connect your Git provider / repository
5. **Compose path:** `docker-compose.yml` (repo root)
6. **Branch:** `main`

---

## Step 4 — Configure environment variables

In Dokploy → your Compose service → **Environment**, paste variables from  
`deploy/docker/env.production.template` and fill in real values.

**Minimum required:**

```env
APP_NAME=Nepal Shop
APP_ENV=production
APP_KEY=base64:YOUR_KEY_HERE
APP_DEBUG=false
APP_URL=https://shop.yourdomain.com

DB_DATABASE=nepalshop
DB_USERNAME=nepalshop
DB_PASSWORD=your_strong_db_password
DB_ROOT_PASSWORD=your_strong_root_password

TRUSTED_PROXIES=*
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning

# Redis (bundled in docker-compose.yml — offloads cache/sessions/queues from MySQL)
CACHE_STORE=redis
CACHE_LIMITER_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=redis
REDIS_PORT=6379
```

### Coolify / Dokploy environment checklist (mandatory)

| Variable | Required value | Why |
|----------|----------------|-----|
| `APP_ENV` | `production` | Wrong value skips `config:cache` and shows non-production on `/health` |
| `APP_DEBUG` | `false` | Prevents stack trace leaks |
| `APP_URL` | `https://your-domain` | No trailing slash; fixes asset and payment URLs |
| `CACHE_STORE` | `redis` | Offloads cache from MySQL (critical on small VPS) |
| `CACHE_LIMITER_STORE` | `redis` | Keeps rate-limit counters off MySQL |
| `SESSION_DRIVER` | `redis` | Offloads session writes from MySQL |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS-only session cookies |
| `QUEUE_CONNECTION` | `redis` | `sync` blocks HTTP workers; `database` hammers MySQL `jobs` table |
| `REDIS_CLIENT` | `predis` | Pure-PHP client — no PECL extension in Docker image |
| `REDIS_HOST` | `redis` | Service name in bundled `docker-compose.yml` |
| `TRUSTED_PROXIES` | `*` | Required behind Coolify/Traefik HTTPS termination |
| `DB_HOST` | `mysql` | Service name in bundled `docker-compose.yml` |
| `SANCTUM_STATEFUL_DOMAINS` | `your-domain.com` | Hostname only (no scheme) for same-host cookie auth |
| `SHOP_DEFAULT_SLUG` | `default` | Matches seeded shop unless you renamed `shops.slug` |
| `FIREBASE_PROJECT_ID` | (optional) | Must match uploaded Firebase credentials when using FCM |

Redis is **always included** in `docker-compose.yml` (no `COMPOSE_PROFILES` needed). After editing Environment, **always Redeploy**, then verify:

```bash
curl -s https://your-domain/health | jq .
# Expect: "env":"production", "db":"ok"
```

Coolify/Dokploy can store these as a `.env` file for Compose — use the UI **“Environment”** tab (equivalent to `env_file: .env` in compose). Full verified example for the gaming demo: [Coolify mandatory environment (ecom.codenepal.xyz)](#coolify-mandatory-environment-ecomcodenepalxyz).

---

## Step 5 — Assign domain & HTTPS

1. Dokploy → Compose service → **Domains**
2. Add: `shop.yourdomain.com`
3. Container port: **80** (service `app`)
4. Enable **HTTPS** / Let’s Encrypt
5. Save

Ensure DNS A record points to the VPS **before** requesting the certificate.

---

## Step 6 — Deploy

Click **Deploy** in Dokploy.

On first start the container will automatically:

- Wait for MySQL and Redis
- Run `php artisan migrate --force`
- Run `php artisan storage:link`
- Cache config/routes/views (production)

Watch **Logs** for the `app` service. Wait until health check passes (`GET /up` → 200).

---

## Step 7 — Upload Firebase credentials

Push notifications need the service account JSON on a **persistent volume**.

**Option A — Dokploy file manager / SFTP**

1. After first deploy, open the `app` container terminal (or volume mount)
2. Upload your Firebase service account to:

   ```
   storage/app/firebase-credentials.json
   ```

**Option B — SSH to VPS**

```bash
# Find volume path (example)
docker volume inspect nepal-shop_app_storage

# Copy file into running container
docker cp firebase-credentials.json CONTAINER_ID:/var/www/html/storage/app/firebase-credentials.json
docker exec -u www-data CONTAINER_ID chmod 600 /var/www/html/storage/app/firebase-credentials.json
```

Set in env:

```env
FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
FIREBASE_PROJECT_ID=nepal-game-zone-app
```

(`FIREBASE_PROJECT_ID` must match the uploaded service-account JSON project.)

---

## Step 8 — First-time database seed (optional)

Only on a **fresh** database:

```bash
docker exec -it <app-container> php artisan db:seed --force
```

Then **immediately change** the admin password:

- URL: `https://shop.yourdomain.com/parrot`
- Default: `admin@bhairav.test` / `password` (if seeded)

---

## Step 9 — Post-deploy smoke tests

| Check | Command / URL |
|-------|----------------|
| Health | `curl -s https://shop.yourdomain.com/health` — expect `"env":"production"`, `"db":"ok"` |
| Up | `curl -s https://shop.yourdomain.com/up` |
| Storefront | Open `https://shop.yourdomain.com` |
| Images | Product images load (`/storage/products/...`) |
| Admin | `https://shop.yourdomain.com/parrot` |
| API | `curl https://shop.yourdomain.com/api/v1/shop` |
| Webhooks | Register eSewa/Khalti URLs (below) |
| FCM | `docker exec <app> php artisan firebase:test-push customer@...` |

**Payment webhooks (production):**

- `https://shop.yourdomain.com/payments/esewa/webhook`
- `https://shop.yourdomain.com/payments/khalti/webhook`

---

## Step 10 — Point Flutter app at production

Build release APK with your live API:

```bash
cd nepal_shop_app/nepal_shop_app
flutter build apk --release \
  --dart-define=API_BASE_URL=https://shop.yourdomain.com/api/v1 \
  --dart-define=GOOGLE_SERVER_CLIENT_ID=YOUR_WEB_CLIENT_ID.apps.googleusercontent.com
```

Distribute the APK or publish to Play Store (`np.com.kushal28.nepalgamezone`, signed AAB via `./scripts/build_play_store_bundle.sh` in the Flutter repo).

---

## Redeploying updates (Coolify / Dokploy)

1. Push changes to Git (`game` branch for Nepal Game Zone)
2. Coolify → **Redeploy** (rebuilds Docker image — runs `npm run build` + `composer install` inside Dockerfile)
3. Migrations run automatically on container start (`RUN_MIGRATIONS=true`)

You do **not** need to edit Docker files on each push unless you change infrastructure (ports, volumes, services). Code + frontend assets are baked into the image at build time.

**Coolify settings (from your screenshot):**
- Build pack: Docker Compose
- Compose path: `/docker-compose.yml`
- Domain: `https://ecom.codenepal.xyz` → `app` service port **80**
- "Preserve repository during deployment" — either setting is fine; image build copies code from Git

To skip migrations on a redeploy (rare):

```env
RUN_MIGRATIONS=false
```

---

## Coolify mandatory environment (ecom.codenepal.xyz)

**Live site:** [https://ecom.codenepal.xyz](https://ecom.codenepal.xyz) — Coolify project **Ecom → production**, Docker Compose build pack, auto-redeploy on GitHub push to `feature/motion-signature` (webhook).

Set these in **Coolify → Environment**, then **Redeploy** (env changes do not apply until the container restarts).

### Live deployment record (2026-12-10)

| Item | Value |
|------|-------|
| Coolify | `https://waterstyle.codenepal.xyz` · project `Ecom` · env `production` · resource `ecom` |
| Repo / branch | `opentechnepal/pet_products_store` · `feature/motion-signature` |
| Build pack | Docker Compose · `/docker-compose.yml` (exposes `app:80`) |
| Domain | `https://ecom.codenepal.xyz` → service `app`, internal port `80`, HTTP→HTTPS redirect |
| Bundled services | `mysql:8.4` (`bhairav` / `bhairav`) + `redis:7-alpine` |
| Volumes | `app-storage` → `/var/www/html/storage/app`, `app-logs` → `/var/www/html/storage/logs`, `mysql-data` → `/var/lib/mysql` |
| Admin panel | **`/admin`** (Filament — not `/parrot`) |
| First boot | Migrations had to be run by hand once: the old `migrate:status | grep Pending` probe fails on an empty database, so the container booted against a schema-less DB. Fixed in `b727ff6` — `entrypoint.sh` now runs `migrate --force --isolated` unconditionally (no-op when nothing is pending). |
| Seeded | `php artisan db:seed --force` (demo catalog, legal + content pages, Shield roles) |

### Verified copy-paste block (no secrets)

Fill in `APP_KEY`, DB passwords, and optional mail/payment/Firebase keys yourself. Do not commit real secrets.

```env
APP_NAME="Bhairav Pet Products"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key:generate
APP_DEBUG=false
APP_URL=https://ecom.codenepal.xyz
APP_TIMEZONE=Asia/Kathmandu
LOG_CHANNEL=stack
LOG_LEVEL=warning
TRUSTED_PROXIES=*

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=bhairav
DB_USERNAME=bhairav
DB_PASSWORD=CHANGE_ME
DB_ROOT_PASSWORD=CHANGE_ME
WAIT_FOR_DB=true
RUN_MIGRATIONS=true

CACHE_STORE=redis
CACHE_LIMITER_STORE=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=redis
REDIS_PORT=6379
WAIT_FOR_REDIS=true

SANCTUM_STATEFUL_DOMAINS=ecom.codenepal.xyz
SHOP_DEFAULT_SLUG=default
SHOP_CURRENCY=NPR
SHOP_CURRENCY_PREFIX="Rs. "
MAIL_MAILER=log
PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false
```

| Variable | Value | Why |
|----------|--------|-----|
| `APP_ENV` | `production` | Enables `config:cache` / `route:cache` / `view:cache` in `entrypoint.sh` |
| `APP_DEBUG` | `false` | No stack traces in browser/API |
| `APP_URL` | `https://ecom.codenepal.xyz` | No trailing slash |
| `CACHE_STORE` / `CACHE_LIMITER_STORE` | `redis` | Catalog cache + rate limits off MySQL |
| `SESSION_DRIVER` | `redis` | Session writes off MySQL |
| `QUEUE_CONNECTION` | `redis` | Order email/FCM listeners must not block PHP-FPM |
| `REDIS_CLIENT` | `predis` | Pure-PHP client — Docker image has no phpredis PECL |
| `REDIS_HOST` / `DB_HOST` | `redis` / `mysql` | Compose service names |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS-only cookies behind Coolify TLS |
| `SANCTUM_STATEFUL_DOMAINS` | `ecom.codenepal.xyz` | Hostname only (no `https://`) |
| `SHOP_DEFAULT_SLUG` | `default` | Matches seeded shop row |
| `MAIL_MAILER` | `log` | No real SMTP yet — set SMTP before taking real orders |
| `FIREBASE_PROJECT_ID` | `nepalshop-first` | Only if FCM JSON is uploaded to the `app-storage` volume |

> **Production email rule:** `App\Support\EmailValidation` switches to `email:rfc,dns` when `APP_ENV=production`. Seeded demo accounts on `@bhairav.test` therefore **cannot log in over the API in production** (`.test` has no DNS MX) — register real addresses. Filament's own login only uses `email`, so `admin@bhairav.test` still works at `/admin`.

Post-deploy verify:

```bash
curl -s https://ecom.codenepal.xyz/health
# Expect: "status":"healthy", "db":"ok", "env":"production"

# Warm Redis catalog cache (second hit should be similar or faster)
curl -s -o /dev/null -w "%{time_total}\n" https://ecom.codenepal.xyz/api/v1/shop
curl -s -o /dev/null -w "%{time_total}\n" https://ecom.codenepal.xyz/api/v1/shop
```

In Coolify **Logs** on boot you should **not** see:

- `WARNING: APP_ENV=...` (means not production)
- `WARNING: QUEUE_CONNECTION=sync` (means queues block HTTP)

---

## Using Dokploy managed MySQL (optional)

Default `docker-compose.yml` includes a `mysql` service (simplest).

To use **Dokploy’s database** instead:

1. Create MySQL in Dokploy → note **internal hostname**
2. Edit `docker-compose.yml` — remove the entire `mysql` service and `depends_on` under `app`
3. Set env: `DB_HOST=<dokploy-mysql-hostname>`
4. Redeploy

---

## Backups

| What | How |
|------|-----|
| Database | `docker exec mysql mysqldump ...` or Dokploy backup |
| Uploads | Backup volume `app_storage` |
| VPS | Hetzner snapshots |

Example DB backup:

```bash
docker exec nepal-shop-mysql-1 mysqldump -u root -p"$DB_ROOT_PASSWORD" nepalshop > backup.sql
```

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| Works after deploy, then hangs / 502 | Check Coolify **Logs** for OOM or MySQL errors. Set `APP_ENV=production`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`. Ensure VPS has ≥4 GB RAM. |
| Coolify shows "healthy" but site dead | Health check uses `/health` (DB probe). If green but site dead, check Traefik/proxy and PHP-FPM logs. |
| 502 / app not starting | Check `app` logs; verify `.env` and `APP_KEY` |
| 500 on first load | DB credentials wrong; check `DB_HOST=mysql` for bundled compose |
| Images 404 | `php artisan storage:link` — entrypoint runs this; check `app_storage` volume |
| Wrong URLs (HTTP) | Set `APP_URL=https://...` and `TRUSTED_PROXIES=*` |
| SSL certificate fails | DNS must point to VPS before requesting cert |
| Migrations fail | Check MySQL health; inspect `wait-for-db` logs |
| FCM / emails not sending | Queue worker runs in container (`queue:work redis`). Set `QUEUE_CONNECTION=redis` (not `sync`). |
| FCM not working | Upload `firebase-credentials.json`; verify `FIREBASE_PROJECT_ID` |
| `env` shows "development" / `local` on `/health` | Coolify still has wrong `APP_ENV`, **or** you edited Environment but did not **Redeploy**. Set `APP_ENV=production`, redeploy, re-check `/health`. Local laptop `.env` does not affect Coolify. |
| Env looks correct in Coolify UI but `/health` still wrong | Stale container — force redeploy/restart so `entrypoint.sh` re-runs `config:cache` with the new env |
| Redis errors / cache fails | Set `REDIS_CLIENT=predis` (not `phpredis`); confirm Redis service is healthy |
| High MySQL load / connection errors | Use `CACHE_STORE=redis`, `CACHE_LIMITER_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`. Verify Redis container is healthy. |

**Shell into app container:**

```bash
docker exec -it <app-container-name> sh
php artisan tinker
```

---

## Local test before Dokploy (optional)

```bash
cd nepal-shop
cp deploy/docker/env.production.template .env
# Edit .env — set APP_KEY, DB passwords, APP_URL=http://localhost:8080

docker compose build
docker compose up -d
chmod +x deploy/docker/smoke-test.sh
./deploy/docker/smoke-test.sh http://localhost:8080
```

Add to `.env` for local compose test:

```env
APP_URL=http://localhost:8080
```

And publish port in `docker-compose.yml` temporarily:

```yaml
ports:
  - "8080:80"
```

---

## Production checklist

See also [production-checklist.md](production-checklist.md).

- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` is HTTPS
- [ ] Admin password changed
- [ ] Live payment keys + webhooks
- [ ] SMTP configured
- [ ] Firebase JSON uploaded
- [ ] `TRUSTED_PROXIES=*`
- [ ] Hetzner firewall allows 80/443 (and Dokploy panel port)

---

## Architecture diagram

```
Internet
   │
   ▼
[Dokploy Traefik + SSL]
   │
   ▼
[app container — nginx + PHP 8.4 + Laravel]
   ├── volume: app_storage (uploads, firebase json)
   ├── [mysql container — MySQL 8] (orders, products, users)
   └── [redis container — Redis 7] (cache, sessions, queue jobs)
```

Flutter app on phones → `https://shop.yourdomain.com/api/v1`

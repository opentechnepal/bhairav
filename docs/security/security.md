# Security

Last updated: 2026-06-10

## Production checklist

Use this before pointing traffic at a live shop. See also [deployment/production-checklist.md](../deployment/production-checklist.md).

### HTTPS and hosting

- Serve the site only over HTTPS; set `APP_URL=https://your-domain.com`.
- Enable `TRUSTED_PROXIES` when behind nginx, Cloudflare, or cPanel reverse proxy so Laravel sees `X-Forwarded-Proto` and generates correct URLs.
- `SecurityHeaders` middleware sets HSTS (`Strict-Transport-Security`) in **production** when the request is secure.
- Never place `.env`, `vendor/`, or `app/` under a web-accessible document root (see [deployment/deployment-cpanel.md](../deployment/deployment-cpanel.md)).

### Application environment

- `APP_ENV=production`, `APP_DEBUG=false` — required so errors do not leak stack traces (including Filament `/parrot`).
- `LOG_LEVEL=warning` or `error` in production.
- Run `php artisan config:cache`, `route:cache`, and `view:cache` after deploy; clear caches when changing `.env`.

### Sessions and CSRF

- `SESSION_SECURE_COOKIE=true` on HTTPS hosts.
- `SESSION_SAME_SITE=strict` (default) for session and remember-me cookies.
- Optional `SESSION_ENCRYPT=true` for encrypted session payloads.
- Remember Me: 7-day cookie duration (`Auth::guard('web')->setRememberDuration`).
- CSRF exemptions are limited to payment webhook and return URLs only (`payments/esewa/*`, `payments/khalti/*`) — not wildcard paths.
- All internal Blade POST forms include `@csrf`.

### Web login throttling

| Control | Limit |
|---------|--------|
| Failed attempts before lockout | 5 per email+IP |
| Lockout duration | 15 minutes |
| Middleware | `throttle:web-login` (5 attempts / 15 min) |
| UI | HTMX countdown via `GET /login/lockout-status` |

### Rate limiting

| Surface | Limit |
|---------|--------|
| API auth (`POST /auth/*`) | 5/minute per IP (`api-auth`) |
| API general (`/api/v1/*`) | 60/minute per user or IP (`api-general`) |
| API order mutations (`POST /checkout`, `POST /orders/*/cancel`) | 10/minute per user (`api-orders`) |
| API forgot-password | 3/hour per email (hashed key) |
| Web login | 5 attempts / 15 min per email+IP (`web-login`) |
| Payment webhooks | 60/minute |
| Marketing unsubscribe (`/email/unsubscribe/{token}`) | 30/minute |
| Password reset (Breeze web) | 6/minute |
| Email verification resend (web) | 6/minute |

### Payment webhooks

eSewa and Khalti gateways **fail closed** in production when secrets or signatures are missing. Use `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=true` only in local development.

Webhook routes return `403` on invalid signatures.

### API

- `User.is_admin` is not mass-assignable and is hidden from API JSON.
- `OrderPolicy::view` allows order owners **or** users with `View:Order` permission.
- API validation errors are normalized to `{ message, errors }` for `api/*`.
- Configure `SANCTUM_TOKEN_EXPIRATION` (minutes) and `SANCTUM_STATEFUL_DOMAINS` for production domains.
- Failed API logins return generic `"Invalid credentials"` (401) and are logged to `login_attempts` (IP, SHA256 email hash, user agent).
- Register/login passwords: min 8 chars with uppercase, lowercase, number, and special character; email validated with `email:rfc` locally and `email:rfc,dns` in production.
- Checkout, orders, and payment verify require verified email (`verified.api` middleware → 403).
- Password reset uses 6-digit OTP (15 min) → UUID `reset_token` (10 min); codes stored hashed.
- Token refresh: `POST /auth/refresh` issues new token and revokes the current one.

### Admin panel (Filament)

- Panel path: `/parrot` only; `/admin` returns 404 (no redirect, to avoid exposing the panel URL). Protected by auth, verified email, and Filament Shield permissions.
- Storefront and admin share the `web` guard — customers logged into the shop are signed out when visiting the panel.
- Team accounts (`UserResource`) are scoped to the current shop; only `super_admin` can manage them.
- **Banned customers** (`is_banned`) cannot log in (web or API), access checkout, or use Sanctum tokens — `EnsureUserIsNotBanned` middleware logs them out on the next request.
- Order policies enforce shop scoping: merchants cannot view or edit orders from another shop even with broad Shield permissions.
- Dashboard widgets respect Shield permissions (orders vs products).
- After adding resources, regenerate permissions: `php artisan shield:generate --all --panel=admin`.
- Change default seeded passwords immediately; restrict `super_admin` to trusted operators.
- Image uploads in admin are capped at **5 MB** via Filament `maxSize(5120)`.
- Ensure `APP_URL` matches the browser URL so Livewire uploads and signed URLs work.

### Production safety net

- **`PreventDebugInProduction`** middleware (registered globally) checks every request: if `APP_DEBUG=true` in production, it logs a critical warning and forces `debug` to `false`. This catches accidental debug enablement on live sites.
- **Health check** at `GET /health` (rate-limited, 60/min) returns DB status, environment name, and a healthy/degraded response code.
- The built-in Laravel `/up` route is also available for load balancer health probes.

## API error responses

The API exception handler returns normalized JSON for all common HTTP errors when the request targets `/api/*` (via `ApiResponse::error()`):

| Status | Response Format |
|--------|----------------|
| 401 (Unauthenticated) | `{ message: "Unauthenticated." }` |
| 403 (Forbidden) | `{ message: "Forbidden." }` or `accountDisabled()` with `errors.email` |
| 404 (Not Found) | `{ message: "Not found." }` |
| 422 (Validation) | `{ message: "...", errors: {...} }` |
| 429 (Rate Limited) | `{ message: "Too many requests. Please slow down." }` |
| 500+ (Server Error) | `{ message: "Something went wrong." }` (local/staging may include actual message) |

There is **no** `success` field. Stack traces, file paths, and line numbers are never exposed in JSON responses.

## Env secrets

- Store payment keys, webhook secrets, `APP_KEY`, DB password, and mail credentials only in `.env` on the server.
- `.env.example` documents variables without real secrets — copy and fill on deploy.
- Never set `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=true` in production.

### Storefront features

- **Marketing unsubscribe** — tokenized links at `/email/unsubscribe/{token}`; rate-limited; no login required.
- **Catalog / showcase mode** — checkout and cart disabled via shop store mode; reduces payment attack surface for brochure sites.
- **Custom domain** — super admin sets shop `domain`; DNS must point to this server; shop resolved by hostname.
- **Content pages** — published pages in footer/sitemap; `Schema::hasTable('shop_pages')` guards partial deploys before migration runs.

### Dependency hygiene

```bash
composer audit
npm audit
```

## Performance

- **Homepage caching**: Product lists (featured, sale, latest) cache **product IDs** for 120 seconds (`SHOP_HOMEPAGE_CACHE_TTL`), scoped by `shop_id` on re-hydration, then re-query with eager loading on hit. Hero slides cache as arrays (240s). Busted automatically via `CatalogCacheService` when products/categories/shop/hero slides change in Filament.
- **API response caching**: `GET /api/v1/shop` (branding only — `popup_ad` stays per-request), `/categories`, and `/settings/public` cache JSON for 600s (`SHOP_API_CACHE_TTL`), keyed by `shop_id`. Invalidated on shop/category saves.
- **Shop model cache**: `ShopService::findCached()` stores the full Shop model in cache for 1 hour (key `shop.{id}.branding`). Clear via `ShopService::clearCache()` after branding updates.  
- **Cache driver**: Defaults to `database` for zero-config setups. For production traffic, set `CACHE_STORE=redis` and `CACHE_LIMITER_STORE=redis` so rate-limit counters are not written to MySQL. Horizon is optional future ops (not bundled).
- **Logging**: Default `LOG_LEVEL=debug` records every request. Set `LOG_LEVEL=warning` in production to avoid filling disk space. For log aggregation tools (CloudWatch, Datadog), set `LOG_FORMAT=json` to emit structured logs.

## HTTP headers

`SetSecurityHeaders` middleware sets:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`
- `Content-Security-Policy` (Tailwind CDN allowed for Blade)
- `Strict-Transport-Security` (production + HTTPS only)

Full API audit: [security-audit-api.md](security-audit-api.md).

## Email verification

- **Web:** Registration sends a signed verification link; checkout and orders require `verified` middleware.
- **API:** Registration sends a 6-digit OTP; checkout/orders/payments return 403 until verified.
- **Admin:** Filament **System → Users** includes a manual **Verify email** action.

## Follow-ups (not enforced in code)

- Consider WAF / bot protection at the CDN or host level for high-traffic stores.

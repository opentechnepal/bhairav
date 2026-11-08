# API Security Audit

Last updated: 2026-06-05

Audit of Laravel API hardening for the Flutter Sanctum mobile client.

## 1. Rate limiting

| Limiter | Scope | Limit | Key |
|---------|-------|-------|-----|
| `api-auth` | `POST /api/v1/auth/*` | 5/min | Client IP |
| `api-general` | All `/api/v1/*` | 60/min | User ID or IP |
| `api-orders` | `POST /checkout`, `POST /orders/{order}/cancel` | 10/min | Authenticated user |

**Config:** `AppServiceProvider::boot()` via `RateLimiter::for()`.

**Cache driver:** `CACHE_STORE=database` (default in `.env.example`) — no Redis required; rate limits persist in the `cache` table on cPanel.

**Routes:** `routes/api.php` — `throttle:api-general` on the v1 group; `throttle:api-auth` on auth POST routes; `throttle:api-orders` on order mutation routes.

## 2. Sanctum token hardening

| Control | Implementation |
|---------|----------------|
| 30-day expiration | `config/sanctum.php` → `expiration` default `43200` minutes; override with `SANCTUM_TOKEN_EXPIRATION` |
| Single session on login | `AuthTokenService::issue(..., singleSession: true)` on register/login/google; revokes all tokens when `SANCTUM_SINGLE_SESSION=true` |
| Scoped abilities | `createToken($name, ['mobile-app'])` — never `*` |
| Ability middleware | `EnsureTokenAbility` aliased as `token.ability` on all `auth:sanctum` API routes |

**Files:**

- `config/sanctum.php`
- `app/Services/AuthTokenService.php`
- `app/Http/Middleware/EnsureTokenAbility.php`
- `routes/api.php`

## 3. Request validation / input sanitization

| Layer | File | Behavior |
|-------|------|----------|
| Base FormRequest | `app/Http/Requests/Api/BaseApiRequest.php` | `strip_tags()` on strings; truncate to 10,000 chars |
| API FormRequests | `app/Http/Requests/Api/*` | Extend `BaseApiRequest` |
| Fallback middleware | `app/Http/Middleware/SanitizeApiInput.php` | Same sanitization on all non-GET API requests |

## 4. Security headers

**Middleware:** `app/Http/Middleware/SetSecurityHeaders.php` (replaces legacy `SecurityHeaders`).

Registered globally on `web` and `api` groups in `bootstrap/app.php`.

| Header | Value |
|--------|-------|
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `SAMEORIGIN` |
| `X-XSS-Protection` | `1; mode=block` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |
| `Content-Security-Policy` | `default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com; ...` |
| `Strict-Transport-Security` | Production HTTPS only |

## 5. File upload security

**Service:** `app/Services/FileUploadService.php`

| Check | Detail |
|-------|--------|
| MIME validation | `finfo` (not extension alone) |
| Allowed types | JPEG, PNG, WebP, GIF |
| Max size | 5 MB |
| Filename | UUID + extension (original name discarded) |
| EXIF stripping | GD rewrite pipeline per format |
| Storage | `storage/app/public` via `public` disk |
| Public URL | `Storage::disk('public')->url($path)` |

**Integration:** `app/Services/ShopService.php` (logo/favicon uploads).

Filament admin uploads remain on Filament's validated `FileUpload` components; use `FileUploadService` for any new programmatic upload paths.

## 6. SQL injection audit

| File | Query | Status |
|------|-------|--------|
| `app/Http/Middleware/IdentifyShop.php` | `whereRaw('LOWER(domain) = ?', [$host])` | **Safe** — bound parameter |
| `app/Services/MarketingContactService.php` | `whereRaw('LOWER(customer_email) = ?', [$email])` | **Safe** — bound parameter |
| `app/Services/ProductSearchService.php` | `whereRaw('0 = 1')` | **Safe** — static, no user input |
| `app/Services/SalesAnalyticsService.php` | `DB::raw('COUNT(*)')`, `SUM(...)`, `COALESCE(...)` | **Safe** — aggregate expressions only, no user input in raw SQL |

**No** `DB::statement()` calls found in `app/`.

**No** unbound `whereRaw()` with interpolated user values found.

## 7. Mass assignment audit

All 25 models under `app/Models/` define explicit `$fillable` (or `#[Fillable]` on `User`).

| Result | Count |
|--------|-------|
| Models with `$fillable` / `#[Fillable]` | 25 |
| Models with `$guarded = []` | 0 |
| Models with neither | 0 |

Sensitive fields (`is_admin`, `user_id` on orders, etc.) are omitted from fillable arrays and set programmatically.

## Cart API access

- `ResolveApiCart` middleware: Bearer token **or** `X-Device-Id` / `device_id` header for guest carts.
- Cart item authorization compares `cart_id` to resolved cart (no cross-user access).
- Stock validated on add/update; no inventory decrement until checkout.

## Environment variables (production)

```env
CACHE_STORE=database
SANCTUM_TOKEN_EXPIRATION=43200
SANCTUM_SINGLE_SESSION=true
```

## Test helpers

API feature tests use `TestCase::actingAsApiUser()` to authenticate with the `mobile-app` token ability required by `EnsureTokenAbility`.

## Follow-ups (optional)

- Wire `FileUploadService` into Filament `FileUpload` save hooks for product/hero images.
- Add feature tests for `EnsureTokenAbility` rejecting wildcard tokens.
- Add feature tests for `FileUploadService` MIME rejection.

# Authentication

Last updated: 2026-06-05

## Flutter local testing

Pass the API base URL at build/run time so the same codebase targets emulator, simulator, or a device on your LAN.

**Android emulator** (host machine is `10.0.2.2`):

```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8001/api/v1
```

**iOS Simulator or desktop:**

```bash
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8001/api/v1
```

**Physical device** (replace with your machine’s LAN IP; serve with `php artisan serve --host=0.0.0.0 --port=8001`):

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.42:8001/api/v1
```

In Dart, read the value (with a dev default if unset):

```dart
const apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://127.0.0.1:8001/api/v1',
);
```

Ensure Laravel `.env` has `APP_URL=http://127.0.0.1:8001` (use port **8001** if Docker/Supabase occupies 8000) so profile/shop image URLs work. Set `SHOP_DEFAULT_SLUG` to your shop’s `shops.slug` value. Demo login: `customer@nepalshop.test` / `password` — see [README — Demo accounts](../../README.md#demo-accounts).

Full URL matrix and curl examples: [api/api.md — Local development & Flutter](../api/api.md#local-development--flutter).

## Web (Laravel Breeze)

Email/password login and registration at `/login` and `/register`. Google OAuth:

- `GET /auth/google` — redirect to Google
- `GET /auth/google/callback` — link or create user, session login

### Web hardening

| Control | Behavior |
|---------|----------|
| CSRF | `@csrf` on all internal POST forms; global middleware with payment webhook exceptions only |
| Login throttling | 5 failed attempts → **15-minute** lockout (`RateLimiter` + `throttle:web-login`; 6th attempt returns **429**) |
| Lockout UI | HTMX polls `GET /login/lockout-status?email=` every second for a live countdown |
| Remember Me | Checkbox on login; **7-day** remember cookie (`setRememberDuration`) |
| Cookie flags | `HttpOnly` (default), `Secure` via `SESSION_SECURE_COOKIE`, `SameSite=strict` (default) |
| Email verification | Registration sends signed verification URL; redirects to `/verify-email` |
| Checkout / orders | Require `verified` middleware (unverified users cannot checkout or view orders) |

Configure in `.env`:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
SESSION_SECURE_COOKIE=false   # local HTTP; true in production
SESSION_SAME_SITE=strict
```

When `APP_ENV=production`, `SESSION_SECURE_COOKIE` defaults to `true` even if unset. Demo `@nepalshop.test` emails use `email:rfc` locally; production API uses `email:rfc,dns`.

Web password reset still uses Laravel’s link-based flow (`/forgot-password` → email link → `/reset-password/{token}`).

### Google Cloud Console

1. Create an OAuth 2.0 Client ID (Web application).
2. Authorized redirect URI: `https://your-domain/auth/google/callback`
3. For Flutter, use the same `GOOGLE_CLIENT_ID` as the server client ID for `id_token` verification.

## Mobile (Sanctum)

Bearer token auth on authenticated `/api/v1/*` routes.

### Auth endpoints

| Endpoint | Purpose |
|----------|---------|
| `POST /api/v1/auth/register` | Sign up; sends 6-digit email verification OTP |
| `POST /api/v1/auth/login` | Sign in; logs failed attempts to `login_attempts` |
| `POST /api/v1/auth/google` | Google Sign-In (`id_token`) |
| `GET /api/v1/auth/me` | Current profile |
| `PATCH /api/v1/profile` | Update name, phone, avatar URL |
| `POST /api/v1/auth/refresh` | Issue new token; revoke current token |
| `POST /api/v1/auth/logout` | Revoke current token |
| `POST /api/v1/auth/logout-all` | Revoke **all** tokens for the user |
| `POST /api/v1/auth/forgot-password` | Send 6-digit password-reset OTP (3/hour per email) |
| `POST /api/v1/auth/verify-otp` | Verify OTP → short-lived `reset_token` (UUID, 10 min) |
| `POST /api/v1/auth/reset-password` | Set new password with `reset_token` |
| `POST /api/v1/auth/verify-email` | Verify 6-digit email OTP (authenticated) |
| `POST /api/v1/auth/resend-verification` | Resend email verification OTP |

### Auth token response

Login, register, google, and refresh return:

```json
{
  "data": {
    "user": { "id": 1, "name": "...", "email": "...", "email_verified_at": null },
    "token": "1|...",
    "token_type": "Bearer",
    "expires_at": "2026-07-05T12:00:00+00:00"
  }
}
```

`expires_at` is ISO 8601 when `SANCTUM_TOKEN_EXPIRATION` is set (minutes). `GET /auth/me` returns the user directly in `data` (no nested `user` key).

### Validation rules (API register / reset)

| Field | Rule |
|-------|------|
| `email` | `email:rfc` locally; `email:rfc,dns` in production; unique on register |
| `password` | Min 8 chars; uppercase, lowercase, number, special character |
| `phone` | Optional; `98xxxxxxxx` |

### Login failures

Failed API login returns **401** with a generic message (never reveals which field is wrong):

```json
{
  "message": "Invalid credentials",
  "errors": { "credentials": ["Invalid credentials"] }
}
```

Each failure is logged to `login_attempts`: `ip`, `email_hash` (SHA256 of email), `attempted_at`, `user_agent`.

### Email verification (API)

- After `POST /auth/register`, a 6-digit OTP is emailed (15 min expiry, stored hashed in `email_verification_otps`).
- Checkout, orders, and payment verification require a verified email (`verified.api` middleware → **403**).
- Google sign-in auto-verifies when Google reports `email_verified`.

### Password reset (API) — OTP flow

1. `POST /auth/forgot-password` with `{ "email": "..." }` — always returns success message (no email enumeration).
2. User receives 6-digit code by email (15 min expiry, `password_reset_otps` table).
3. `POST /auth/verify-otp` with `{ "email": "...", "code": "123456" }` → `{ "reset_token": "uuid", "expires_in_minutes": 10 }`.
4. `POST /auth/reset-password` with `{ "reset_token": "...", "password": "...", "password_confirmation": "..." }` — token invalidated after use.

Rate limit: **3 forgot-password requests per hour per email**.

### Token lifecycle

Set in `.env`:

```env
SANCTUM_TOKEN_EXPIRATION=43200
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1,your-domain.com
```

Use `POST /auth/refresh` to rotate the current token before expiry. On `401`, clear local storage and re-authenticate.

## Flutter integration

1. **Secure storage** — Persist `data.token` from login/register/google/refresh in `flutter_secure_storage`. Never log the token.
2. **API client** — Send `Authorization: Bearer {token}` on every authenticated request.
3. **Google Sign-In** — `POST /api/v1/auth/google` with `{ "id_token": "..." }`.
4. **Session check** — On app start, `GET /api/v1/auth/me`. On `401`, clear storage and show login.
5. **Token refresh** — `POST /api/v1/auth/refresh` before expiry (optional; re-login also works).
6. **Logout** — `POST /api/v1/auth/logout`; clear local storage.
7. **Logout everywhere** — `POST /api/v1/auth/logout-all` revokes all tokens (including current).
8. **Password reset (in-app OTP)** — forgot → verify code → reset with `reset_token` (no email deep link required).
9. **Email verification** — After register, prompt for 6-digit code via `POST /auth/verify-email`; block checkout/orders until `email_verified_at` is set.
10. **Profile** — `PATCH /api/v1/profile` with `name` (required), optional `phone` (`98xxxxxxxx`), optional `avatar` (HTTPS URL).

App routes: `/forgot-password` → `/verify-password-otp` → `/reset-password?reset_token=…`; `/verify-email` for post-register verification.

## Google (Flutter)

`POST /api/v1/auth/google` with body `{ "id_token": "..." }`. The server verifies the token with Google and applies the same linking rules as web. Never auto-assigns admin or merchant roles.

### Important flow note

Current mobile implementation is **ID-token exchange**:

1. Flutter obtains Google `id_token`.
2. Flutter calls `POST /api/v1/auth/google`.
3. API returns Sanctum token in JSON response.

## FCM device registration

| Endpoint | When |
|----------|------|
| `POST /api/v1/devices` | After login and on FCM token refresh |
| `DELETE /api/v1/devices` | Optional explicit unregister |
| `POST /api/v1/auth/logout` | Send `fcm_token` in body to remove device |

### Flutter 401 handling

In your Dio interceptor: on `401`, clear `flutter_secure_storage`, then `GoRouter` redirect to login. Call `GET /auth/me` on cold start to restore session.

Push payload (`data`):

```json
{
  "type": "order_status",
  "order_uuid": "...",
  "status": "shipped",
  "order_number": "ORD-..."
}
```

Tap notification → navigate to order detail screen.

## Admin: manual email verification

Super admins can verify users from **System → Users** in Filament (`Verify email` row action).

## Database tables (auth)

| Table | Purpose |
|-------|---------|
| `login_attempts` | Failed API login audit log |
| `password_reset_otps` | Hashed 6-digit reset codes (15 min) |
| `password_reset_sessions` | UUID reset tokens after OTP verify (10 min) |
| `email_verification_otps` | Hashed 6-digit email verification codes (15 min) |

Mailables: `PasswordResetOtpMail`, `EmailVerificationOtpMail` (API). Web reset still uses `mail/password-reset.blade.php`.

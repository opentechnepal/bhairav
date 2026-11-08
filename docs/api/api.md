# API reference

Last updated: 2026-06-09

Base path: `/api/v1` (requires `shop` middleware).

Full order/checkout details: [features/orders.md](../features/orders.md).

## Local development & Flutter

Run the Laravel API locally, then point your Flutter app at it.

| Surface | URL |
|---------|-----|
| API base | `http://127.0.0.1:8001/api/v1` |
| Web storefront | `http://127.0.0.1:8001/` |
| Admin panel | `http://127.0.0.1:8001/parrot` |

Start the server from the project root:

```bash
php artisan serve --port=8001
```

Use port **8001** if 8000 is taken (common when Docker/Supabase is running). Set `APP_URL` to the same host and port.

### Platform-specific API base URL

| Target | `API_BASE_URL` |
|--------|----------------|
| iOS Simulator, desktop Flutter (Linux/macOS/Windows) | `http://127.0.0.1:8001/api/v1` |
| Android Emulator | `http://10.0.2.2:8001/api/v1` — **not** `127.0.0.1` (that is the emulator itself) |
| Physical phone on same Wi‑Fi | `http://{YOUR_LAN_IP}:8001/api/v1` — bind the server to all interfaces: `php artisan serve --host=0.0.0.0 --port=8001` |

Set `APP_URL` in `.env` so absolute URLs in JSON (`logo_url`, `image_url`, etc.) resolve correctly:

```env
APP_URL=http://127.0.0.1:8001
SESSION_SECURE_COOKIE=false
```

After changing `APP_URL`, restart `php artisan serve`.

### Quick smoke tests (curl)

Shop branding (no auth):

```bash
curl -s http://127.0.0.1:8001/api/v1/shop | jq .
```

Login (returns Sanctum token in `data.token`):

```bash
curl -s -X POST http://127.0.0.1:8001/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"customer@nepalshop.test","password":"password"}' | jq .
```

Demo accounts (from `php artisan migrate --seed`): see [README — Demo accounts](../../README.md#demo-accounts).

- **Customer:** `customer@nepalshop.test` / `password`
- **Admin:** `admin@nepalshop.test` / `password` (admin UI, not typical for the mobile app)

Flutter `dart-define` and auth flows: [features/authentication.md](../features/authentication.md#flutter-local-testing).

## Response envelope

Success:

```json
{
  "data": { }
}
```

Optional `meta` on some endpoints (e.g. checkout payment redirect).

Error (validation, business rules):

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["Please verify your email address before continuing."]
  }
}
```

| Status | Meaning |
|--------|---------|
| 401 | Missing/invalid bearer token, or invalid login credentials |
| 403 | Email verification required (checkout/orders/payments), or account disabled (banned) |
| 422 | Validation or domain error (empty cart, insufficient stock) |
| 429 | Rate limit exceeded (`api-auth`: 5/min IP; `api-general`: 60/min; `api-orders`: 10/min user) |

## Public

| Method | Path | Description |
|--------|------|-------------|
| GET | `/shop` | Shop branding JSON (`payment_gateways` includes `cod` when enabled) |
| GET | `/settings/public` | Store branding for mobile theme (`storeName`, `primaryColor`, `accentColor`, `logo`, `currency`, `currencyPrefix`) |
| POST | `/auth/register` | Register; sends verification OTP (rate limited) |
| POST | `/auth/login` | Login; generic error on failure (rate limited) |
| POST | `/auth/google` | Google `id_token` → Sanctum token |
| POST | `/auth/forgot-password` | Send password-reset OTP email (rate limited) |
| POST | `/auth/verify-otp` | Verify reset OTP → `reset_token` UUID |
| POST | `/auth/reset-password` | Reset password with `reset_token` (rate limited) |
| GET | `/categories` | Category list |
| GET | `/locations` | Nepal provinces/districts |
| GET | `/products` | Product list (paginated). Query: `q`, `category`, `min_price`, `max_price`, `tag`, `in_stock`, `featured`, `on_sale`, `sort` |
| GET | `/products/{slug}` | Product detail |

### `GET /products` query parameters

| Param | Type | Description |
|-------|------|-------------|
| `q` | string | Search name, description, SKU (FULLTEXT) |
| `category` | string | Category slug |
| `min_price` / `max_price` | number | Price range |
| `tag` | string | Tag slug |
| `in_stock` | `1` / `true` | Only in-stock products |
| `featured` | `1` / `true` | `is_featured` products |
| `on_sale` | `1` / `true` | `compare_price` > `price` (Special offers) |
| `sort` | string | `newest`, `price_asc`, `price_desc`, `popular` |

## Authenticated (`Authorization: Bearer {token}`)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/auth/me` | Current user (`UserResource`) |
| PATCH | `/profile` | Update name, phone, avatar URL |
| PATCH | `/profile/password` | Change password (`current_password`, `password`, `password_confirmation`) |
| DELETE | `/profile` | Delete account (`password` required) |
| POST | `/auth/refresh` | Rotate token (new token, old revoked) |
| POST | `/auth/logout` | Revoke current token |
| POST | `/auth/logout-all` | Revoke **all** tokens (optional `fcm_token` in body) |
| POST | `/auth/verify-email` | Verify email with 6-digit OTP |
| POST | `/auth/resend-verification` | Resend email verification OTP |
| POST | `/devices` | Register FCM token (`fcm_token`, `platform`: android/ios) |
| DELETE | `/devices` | Unregister FCM token (`fcm_token` in body) |
| GET | `/addresses` | List saved addresses |
| POST | `/addresses` | Create address |
| PATCH | `/addresses/{id}` | Update address |
| PATCH | `/addresses/{id}/default` | Set as default address |
| DELETE | `/addresses/{id}` | Delete address |
| GET | `/cart` | Cart contents (`variant_id`, `variant_name` on line items) |
| POST | `/cart/items` | Add line item |
| PATCH | `/cart/items/{id}` | Update quantity |
| DELETE | `/cart/items/{id}` | Remove line |

### Verified email required

These routes return **403** if `email_verified_at` is null:

| Method | Path | Description |
|--------|------|-------------|
| POST | `/checkout` | Place order — see [Checkout request](#checkout-request) |
| GET | `/orders` | User's orders (paginated) |
| GET | `/orders/{order_number}` | Order detail + `status_history` (UUID also accepted) |
| POST | `/orders/{order_number}/cancel` | Cancel own order (`pending` or `confirmed` only) |
| POST | `/payments/{order_number}/verify` | Verify mobile payment return (UUID also accepted) |

### Auth response envelope

Login, register, google, refresh:

```json
{
  "data": {
    "user": {
      "id": 1,
      "name": "...",
      "email": "...",
      "phone": null,
      "avatar": null,
      "email_verified_at": null
    },
    "token": "1|...",
    "token_type": "Bearer",
    "expires_at": "2026-07-05T12:00:00+00:00"
  }
}
```

`GET /auth/me` returns the user directly in `data` (no nested `user` key).

Password reset verify-otp response:

```json
{
  "data": {
    "reset_token": "550e8400-e29b-41d4-a716-446655440000",
    "expires_in_minutes": 10
  }
}
```

## Checkout request

`POST /checkout` body (one address source required):

```json
{
  "shipping_address_id": 1,
  "payment_method": "cod",
  "notes": "Call before delivery"
}
```

Or inline Nepal address + `payment_gateway` / `payment_method`:

```json
{
  "name": "Ram Shrestha",
  "email": "ram@example.com",
  "phone": "9800000001",
  "province": "Bagmati",
  "district": "Kathmandu",
  "street": "Thamel",
  "payment_method": "esewa"
}
```

Or structured `shipping_address` object (international-style fields supported alongside Nepal fields).

**Payment methods:** `cod`, `bank_transfer`, `manual`, `esewa`, `khalti` (availability from `GET /shop` → `payment_gateways`).

## Order response fields

| Field | Type | Notes |
|-------|------|-------|
| `order_number` | string | `ORD-2026-000001` — preferred public identifier |
| `uuid` | string | Legacy/stable alternate key |
| `status` | string | `pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`, `refunded` |
| `payment_status` | string | `pending`, `paid`, `failed`, `refunded` |
| `payment_method` | string | Gateway used at checkout |
| `discount_amount`, `tax_amount` | number | From cart/coupon |
| `status_history` | array | Timeline when loaded on detail endpoint |

## Checkout payment metadata

`POST /checkout` returns `data` for the order and may include payment instructions in `meta.payment`.

- eSewa:
  - `type: "form"`
  - `form_action`
  - `form_fields`
- Khalti:
  - `type: "redirect"`
  - `redirect_url`
- COD / bank transfer:
  - `type: "instructions"` or order-only response (no redirect)

Flutter should use this response as the source of truth for payment handoff, then call:

- `POST /payments/{order_number}/verify` (or `{uuid}`)

with gateway return params after WebView/browser return.

## Notes for Flutter clients

- API auth path is `/api/v1/auth/login` (not `/api/v1/login`).
- Cart API is authenticated; guest-cart merge uses `X-Device-Id` header — see [features/cart.md](../features/cart.md).
- Validation and domain failures use `422` with `{ message, errors }`.
- Password reset is a 3-step OTP flow (not email deep-link token).
- Use `POST /auth/refresh` to rotate tokens; handle `401` by clearing storage.
- Banned accounts (`is_banned`) receive **403** with `message: "This account has been disabled."` on login and on any authenticated API call; existing Sanctum tokens are revoked.
- Prefer `order_number` in URLs; `uuid` remains supported for backward compatibility.

## Push notifications

Register device after login. Laravel sends FCM on **order placed** and **status updates** when Firebase credentials are configured (`FIREBASE_CREDENTIALS`).

Payload data keys: `type` (`order_placed` | `order_status`), `order_uuid`, `order_number`, `status`.

See [features/authentication.md](../features/authentication.md), [features/orders.md](../features/orders.md), and [mobile/flutter-app-prompt.md](../mobile/flutter-app-prompt.md).

See [openapi.yaml](openapi.yaml) for machine-readable definitions.

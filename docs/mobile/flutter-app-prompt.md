# Flutter app — Cursor prompt

Copy everything inside the code block below into a **new Flutter project** in Cursor Agent mode.

---

```text
Build a production-quality Flutter storefront app for the Nepal Shop Laravel API.

## Backend docs (read first)

The API lives in a sibling Laravel repo. Read these files from the backend project:

- docs/api/api.md
- docs/features/orders.md
- docs/api/openapi.yaml
- docs/features/authentication.md
- docs/features/payments.md
- docs/architecture/architecture.md
- docs/mobile/flutter-integration.md (current mobile integration status; store mode not on Flutter yet)

Local API (php artisan serve from backend repo):

  Web:     http://127.0.0.1:8001/
  Admin:   http://127.0.0.1:8001/parrot
  API:     http://127.0.0.1:8001/api/v1

  Use port 8001 if Docker/Supabase occupies 8000.

Platform-specific API_BASE_URL (dart-define):

  iOS Simulator / desktop:  http://127.0.0.1:8001/api/v1
  Android emulator:         http://10.0.2.2:8001/api/v1   (NOT 127.0.0.1)
  Physical phone (Wi-Fi):   http://{YOUR_LAN_IP}:8001/api/v1
                            + php artisan serve --host=0.0.0.0 --port=8001

Laravel .env: APP_URL=http://127.0.0.1:8001, SHOP_DEFAULT_SLUG=<your shops.slug>

Examples:

  flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8001/api/v1
  flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8001/api/v1

Demo customer: customer@nepalshop.test / password (see backend README).

Details: docs/api/api.md#local-development--flutter, docs/features/authentication.md

## Stack

- Flutter 3.x, Dart 3
- flutter_riverpod
- dio + interceptors
- go_router
- flutter_secure_storage (Sanctum token)
- google_sign_in (id_token only — NOT Firebase Auth)
- firebase_core + firebase_messaging (FCM push only — NOT Firestore)
- cached_network_image
- webview_flutter (eSewa/Khalti payment)
- app_links (optional, for payment deep links)

Do NOT use Firebase Authentication or Firestore. Laravel owns users and orders.

## Project structure

lib/
  core/           env, dio_client, api_exception, router
  features/
    auth/
    shop/
    catalog/
    cart/
    checkout/
    orders/
    addresses/
    profile/
  shared/         widgets, validators (Nepal phone 98xxxxxxxx)

## Auth

- POST /auth/login, /auth/register, /auth/google → store `data.token` in secure storage
- Auth response includes `token_type: "Bearer"` and `expires_at` (ISO 8601 when `SANCTUM_TOKEN_EXPIRATION` is set)
- POST /auth/refresh → rotate token (new token, old revoked)
- GET /auth/me on app start; 401 → clear storage → go to login
- POST /auth/logout with optional fcm_token in body
- POST /auth/logout-all revokes **all** tokens
- Password reset (OTP): POST /auth/forgot-password → POST /auth/verify-otp → POST /auth/reset-password with `reset_token`
- Email verification: POST /auth/verify-email with 6-digit code; POST /auth/resend-verification
- Checkout/orders return 403 until `email_verified_at` is set — show `/verify-email` screen
- PATCH /profile (name, phone, avatar URL)

Dio interceptor: Authorization: Bearer {token}

On any 401: clear token, navigate to /login via GoRouter.

Note: login/register return `{ data: { user, token, token_type, expires_at } }`; GET /auth/me returns `{ data: User }` without nested user key.

## FCM

After login and on token refresh:

  POST /devices { fcm_token, platform: android|ios }

On logout, send fcm_token in POST /auth/logout body.

Handle notification tap: read `data.order_uuid` (and `data.order_number`) → open order detail.
Push types: `order_placed`, `order_status`.

## Catalog

- GET /shop → theme (primary color, logo_url, name, payment_gateways)
- GET /products?page=1&category_slug=&sort= → paginated list (15/page; filters: min_price, max_price, tag, in_stock)
- GET /products/featured
- GET /products/{slug} → variants, images, tags, compare_price, discount_percentage
- GET /categories → nested children tree
- GET /categories/{slug}/products
- GET /locations?province=&district=&municipality= for address picker

See docs/features/catalog.md for full product JSON shape.

## Cart & checkout

- Cart: Bearer token OR X-Device-Id header (stable UUID per install) for guest carts
- Send same X-Device-Id on login/register/google to auto-merge guest cart
- POST /cart/merge after login if needed (authenticated only)
- GET/POST/PATCH/DELETE /cart/items; POST/DELETE /cart/coupon
- Cart response: full summary (subtotal, discount_amount, total, nested product/variant on items)
- See docs/features/cart.md
- GET /addresses, POST/PATCH/DELETE /addresses, PATCH /addresses/{id}/default
- POST /checkout with shipping_address_id OR inline address + payment_method (cod|bank_transfer|manual|esewa|khalti)

Payment flow:

1. checkout response → meta.payment (form fields or redirect_url)
2. Open WebView
3. On redirect, parse query params OR custom scheme nepalshop://payment/return?order_uuid=...&pidx=...
4. POST /payments/{order_number}/verify with gateway params (uuid also accepted)
5. Poll GET /orders/{order_number} until payment_status is paid or status advances past pending

## Orders

- GET /orders, GET /orders/{order_number} (includes status_history on detail)
- Order fields: order_number, status (pending|confirmed|processing|shipped|delivered|cancelled|refunded), payment_status (pending|paid|failed|refunded)
- POST /orders/{order_number}/cancel when status is pending or confirmed

## White-label

Support build flavors (dev, staging, prod, clientA):

- Different app name, icon, bundle ID per flavor
- dart-define API_BASE_URL per client
- Runtime branding from GET /shop (do not hardcode colors if API provides them)

## Quality

- Loading and error states on every screen
- Empty states: cart, orders, search
- Phone validator: ^98[0-9]{8}$
- README with setup, flavors, Google Cloud Console steps, Firebase FCM setup (google-services.json / GoogleService-Info.plist)
- Widget test for login; unit test for phone validator

## Deliverables

1. Runnable Flutter app in mobile/ or separate repo
2. README
3. List any API gaps found

Start with: project scaffold, dio + auth + router, then shop home + product list, then cart/checkout.
```

---

## After the app is created

1. Add `google-services.json` / `GoogleService-Info.plist` from your Firebase project (FCM only).
2. Set `GOOGLE_CLIENT_ID` in Laravel `.env` to match the OAuth client used for `id_token` verification.
3. Register Android intent filter for `nepalshop://payment/return` if using custom scheme handoff.

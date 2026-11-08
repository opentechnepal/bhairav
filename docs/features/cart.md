# Cart system

Last updated: 2026-06-05

Dual-mode cart: **session-based for web guests**, **database-persisted for authenticated users**, with merge on login. Stock is validated at add/update; inventory decrements only at order confirmation.

## Data model

| Table | Columns |
|-------|---------|
| `carts` | `shop_id`, `user_id` (nullable), `session_id` (nullable), `coupon_id` (nullable) |
| `cart_items` | `cart_id`, `product_id`, `product_variant_id`, `quantity`, `unit_price` (snapshot) |
| `coupons` | `code`, `type` (`percentage` / `fixed` / `free_shipping`), `value`, `min_order_amount`, `max_uses`, `used_count`, `starts_at`, `expires_at`, `is_active` |

## Identity resolution

| Client | Cart key |
|--------|----------|
| Web guest | Laravel `session_id` |
| Web authenticated | `user_id` |
| API guest | `X-Device-Id` or `device_id` header → stored as `device:{id}` in `session_id` |
| API authenticated | `user_id` (Bearer token) |

## CartService

| Method | Description |
|--------|-------------|
| `getCart()` | Get or create cart for current identity |
| `addItem(product_id, variant_id?, quantity)` | Validates stock, snapshots price, merges duplicate lines |
| `updateItem(cart_item_id, quantity)` | `quantity` 0 removes line |
| `removeItem(cart_item_id)` | Delete line |
| `applyCoupon(code)` | Validate and attach coupon |
| `removeCoupon()` | Detach coupon |
| `mergeGuestCart(User, session_id?)` | After login — **max quantity** per product/variant, capped to stock |
| `getCartSummary(shipping?)` | Full breakdown (see below) |
| `clearCart()` | Empty items and coupon (after checkout) |

### Cart summary shape (API + internal)

```json
{
  "id": 1,
  "items": [{
    "id": 5,
    "product": { "id": 12, "name": "...", "slug": "..." },
    "variant": { "id": 3, "name": "Large", "sku": "..." },
    "quantity": 2,
    "unit_price": 500,
    "subtotal": 1000,
    "image_url": "https://..."
  }],
  "subtotal": 1000,
  "discount_amount": 100,
  "discount_type": "percentage",
  "shipping_cost": 0,
  "tax_amount": 0,
  "total": 900,
  "coupon": { "code": "SAVE10", "type": "percentage", "value": 10 },
  "item_count": 2
}
```

Shipping in summary is `0` until checkout address is known; `free_shipping` coupons zero out shipping when a rate is passed. Tax uses `SHOP_TAX_RATE` in `.env` (default `0`).

## API (`/api/v1`)

Cart routes accept **Bearer token OR `X-Device-Id` header** (middleware `api.cart`).

| Method | Path | Auth |
|--------|------|------|
| GET | `/cart` | Token or device |
| POST | `/cart/items` | Token or device |
| PATCH | `/cart/items/{id}` | Token or device — `quantity` 0 removes |
| DELETE | `/cart/items/{id}` | Token or device |
| POST | `/cart/coupon` | Token or device — `{ "code": "SAVE10" }` |
| DELETE | `/cart/coupon` | Token or device |
| POST | `/cart/merge` | **Sanctum only** — `{ "session_id": "device-uuid" }` optional if header set |

Login/register/google auto-merge when `X-Device-Id` is sent on the auth request.

### Guest cart example

```bash
curl -s -H "Accept: application/json" -H "X-Device-Id: flutter-device-001" \
  http://127.0.0.1:8001/api/v1/cart
```

## Web (Blade + HTMX)

| Path | Description |
|------|-------------|
| `GET /cart/drawer` | Slide-in cart panel (header cart icon) |
| `GET /cart/badge` | Item count for badge (polls every 30s) |
| `PATCH /cart/items/{id}` | Qty +/- in drawer |
| `POST /cart/coupon` | Apply coupon inline |
| `DELETE /cart/coupon` | Remove coupon |
| `GET /cart` | Full cart page |

Add-to-cart from product cards opens the drawer via HTMX. Badge updates via OOB swap after cart changes.

## Checkout integration

`CheckoutService` uses `getCartSummary()` for totals (discounts, free shipping). Coupon `used_count` increments on successful order. Cart cleared via `clearCart()` after order creation.

## Coupons (admin)

No Filament resource yet — create coupons via tinker, seeder, or direct DB:

```php
\App\Models\Coupon::create([
    'shop_id' => 1,
    'code' => 'SAVE10',
    'type' => \App\Enums\CouponType::Percentage,
    'value' => 10,
    'is_active' => true,
]);
```

See [api/api.md](../api/api.md) and [api/openapi.yaml](../api/openapi.yaml).

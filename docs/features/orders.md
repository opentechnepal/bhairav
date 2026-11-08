# Orders & checkout

Last updated: 2026-06-05

Order lifecycle, checkout (web HTMX + API), addresses, notifications, and admin tools.

## Order model

| Field | Description |
|-------|-------------|
| `order_number` | Public ID, format `ORD-{YEAR}-{6-digit}` (auto-generated in `OrderObserver`) |
| `uuid` | Stable internal route key fallback for legacy clients |
| `status` | Fulfillment: `pending` → `confirmed` → `processing` → `shipped` → `delivered` (or `cancelled` / `refunded`) |
| `payment_status` | `pending`, `paid`, `failed`, `refunded` (separate from fulfillment) |
| `payment_method` | `cod`, `bank_transfer`, `manual`, `esewa`, `khalti`, etc. |
| `shipping_address` | JSON snapshot at checkout (also denormalized Nepal fields for legacy views) |
| `discount_amount`, `tax_amount` | Persisted from cart summary |
| `admin_notes` | Private staff notes (not exposed to customers) |

### Status state machine

```
pending → confirmed → processing → shipped → delivered
   ↓          ↓           ↓
cancelled  cancelled   cancelled
delivered → refunded (admin)
```

Customer self-cancel: **`pending`** or **`confirmed`** only.

## Core services

| Service | Role |
|---------|------|
| `OrderService::createFromCart()` | Transactional checkout: stock check, atomic deduction, snapshots, clear cart, dispatch `OrderPlaced` |
| `OrderService::updateStatus()` | Validates transitions, timestamps, `order_status_history`, `OrderStatusUpdated`, FCM |
| `OrderService::cancel()` | Restore stock, refund note if already paid |
| `CheckoutService` | Thin wrapper calling `OrderService` (web + legacy callers) |
| `FcmNotificationService` | Firebase HTTP v1 per device; removes invalid tokens on 404 |
| `OrderInvoiceService` | DOMPDF invoice generation (Filament action) |

## Events (queued listeners)

| Event | Listeners |
|-------|-----------|
| `OrderPlaced` | `SendOrderConfirmationEmail`, `NotifyShopStaffOnOrderPlaced`, `SendOrderPushNotification`, `UpdateInventoryReport` |
| `OrderStatusUpdated` | `SendStatusUpdateEmail`, `NotifyShopStaffOnOrderStatusUpdated`, `SendStatusPushNotification` |

Run a queue worker in production: `php artisan queue:work`.

## Web checkout (HTMX)

Authenticated + verified users at `/checkout`:

| Step | Route | Description |
|------|-------|-------------|
| 1 Address | `GET /checkout/address` | Saved addresses or new address form (HTMX partial swap) |
| 2 Delivery | `GET /checkout/delivery` | Zone-based shipping / free-shipping coupon |
| 3 Review | `GET /checkout/review` | Line items, totals, payment method, notes |
| 4 Confirm | `GET /checkout/confirmation/{order}` | Order number, status, “Track order” CTA |

`POST /checkout` places the order. Payment methods: COD, bank transfer (`manual`), eSewa, Khalti (when enabled).

## API checkout

`POST /api/v1/checkout` (verified email required).

**Address** — one of:

- `shipping_address_id` or `address_id` (saved address)
- `shipping_address` object (`first_name`, `last_name`, `phone`, `address_line_1`, …)
- Inline Nepal fields: `name`, `email`, `phone`, `province`, `district`, `street`, …

**Payment** — `payment_method` or `payment_gateway`: `cod`, `bank_transfer`, `manual`, `esewa`, `khalti`.

**Optional:** `notes`.

### Order endpoints

| Method | Path | Description |
|--------|------|-------------|
| GET | `/orders` | Paginated order history |
| GET | `/orders/{order_number}` | Detail + items + `status_history` (UUID also accepted) |
| POST | `/orders/{order_number}/cancel` | Self-cancel when `pending` or `confirmed` |
| POST | `/payments/{order_number}/verify` | Verify gateway return (UUID also accepted) |

### Address endpoints

| Method | Path | Description |
|--------|------|-------------|
| GET | `/addresses` | List (default first) |
| POST | `/addresses` | Create |
| PATCH | `/addresses/{id}` | Update |
| PATCH | `/addresses/{id}/default` | Set default |
| DELETE | `/addresses/{id}` | Delete |

## Order JSON (`OrderResource`)

```json
{
  "uuid": "...",
  "order_number": "ORD-2026-000042",
  "status": "pending",
  "payment_status": "pending",
  "payment_method": "cod",
  "subtotal": 1000,
  "discount_amount": 0,
  "shipping_amount": 100,
  "tax_amount": 0,
  "total": 1100,
  "items": [
    {
      "product_name": "Tea",
      "variant_name": "250g",
      "sku": "TEA-250",
      "quantity": 2,
      "unit_price": 500,
      "subtotal": 1000
    }
  ],
  "status_history": [
    {
      "status": "pending",
      "note": "Order placed",
      "changed_by": null,
      "created_at": "2026-06-05T10:00:00+00:00"
    }
  ],
  "shipping_address": { "province": "Bagmati", "district": "Kathmandu", "street": "Thamel" }
}
```

## Push notifications

Register device: `POST /devices` with `fcm_token`, `platform`.

FCM data payload keys: `type` (`order_placed` | `order_status`), `order_number`, `order_uuid`, `status`.

Tokens stored in `user_devices`; invalid tokens are removed automatically.

## Filament admin

**Sales → Orders** — list with status + payment badges, filters (status, payment, date range), search by order number or customer email.

**View order** — summary, line items, shipping address, status history timeline.

**Actions:**

- **Update status** — dropdown + optional note (triggers `OrderService::updateStatus`, sends email + push)
- **Add admin note** — private `admin_notes`
- **Print invoice** — PDF via DOMPDF

**Dashboard widgets:** today's orders/revenue, pending orders, 30-day revenue chart, low stock products, recent orders.

COD workflow: **Confirm COD** (pending → confirmed) → fulfill → **Cash collected** (marks paid, moves to processing).

Manual/bank transfer: **Confirm payment received** when customer pays offline.

## Payment gateway interface

`App\Payments\PaymentGateway` — stub for future Stripe/PayPal. Implemented: `CashOnDeliveryGateway`, `BankTransferGateway`. Existing eSewa/Khalti remain in `PaymentManager`.

See also: [payments.md](payments.md), [api/api.md](../api/api.md), [admin/admin-guide.md](../admin/admin-guide.md).

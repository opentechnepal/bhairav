# Payments

Last updated: 2026-06-05

## Gateways

| Gateway | API `payment_method` | Web flow | Webhook |
|---------|---------------------|----------|---------|
| eSewa | `esewa` | Form POST to ePay | `POST /payments/esewa/webhook` |
| Khalti | `khalti` | Redirect to Khalti | `POST /payments/khalti/webhook` |
| Cash on delivery | `cod` | No online payment | — |
| Bank transfer / QR | `manual`, `bank_transfer` | Checkout preview + payment instructions page | — |

**Manual / QR payments (Nepal):** Merchants configure multiple methods in admin (**Settings → Store settings → Payments**): bank account + QR, eSewa ID + QR, Khalti, Fonepay, Connect IPS, etc. `GET /shop` includes `manual` in `payment_gateways` when at least one method is configured. Checkout/API responses include `meta.payment.methods[]` with `qr_url`, `wallet_id`, and bank fields.

`App\Payments\PaymentGateway` interface stubs future Stripe/PayPal; COD and bank transfer have concrete gateway classes.

## Order payment vs fulfillment status

- **`payment_status`** on the order: `pending`, `paid`, `failed`, `refunded`
- **`status`** (fulfillment): `pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`, `refunded`

Online gateways mark `payment_status` → `paid` and `status` → `confirmed` on successful verify. COD stays `payment_status: pending` until admin collects cash or confirms payment.

## Environment variables

```env
ESEWA_MERCHANT_CODE=EPAYTEST
ESEWA_SECRET_KEY=
ESEWA_ENVIRONMENT=test

KHALTI_SECRET_KEY=
KHALTI_PUBLIC_KEY=
KHALTI_WEBHOOK_SECRET=
KHALTI_ENVIRONMENT=test

PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false
```

In **production**, webhooks are rejected if secrets are missing or signatures invalid. In local/testing, unsigned webhooks are accepted only when `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=true`.

## Test credentials

eSewa sandbox uses merchant code `EPAYTEST` with documented test secret from eSewa developer docs. Khalti provides test keys from the merchant dashboard (test environment).

## Idempotency

`OrderService::markAsPaid` is safe to call multiple times for the same completed payment.

## Mobile (Flutter) payment flow

For API clients:

1. Call `POST /api/v1/checkout`.
2. Read `meta.payment` from the response:
   - eSewa: submit form data in WebView/browser
   - Khalti: open redirect URL
3. On gateway return, call `POST /api/v1/payments/{order_number}/verify` with return params (`uuid` also accepted).
4. Refresh order state via `GET /api/v1/orders/{order_number}` — check `payment_status` and `status`.

This project currently uses WebView/browser handoff for eSewa/Khalti in mobile, not native SDK integration.

## Mobile deep-link return contract

Configure in `.env`:

```env
MOBILE_PAYMENT_RETURN_SCHEME=nepalshop
MOBILE_PAYMENT_RETURN_HOST=payment
```

Flutter should register a custom URL scheme (e.g. `nepalshop://payment/return`) and intercept redirects from the payment WebView. Example target URL shape:

```text
nepalshop://payment/return?order_uuid={uuid}&pidx={khalti_pidx}
```

After intercepting gateway query parameters, call:

```http
POST /api/v1/payments/{order_number}/verify
Authorization: Bearer {token}
```

with the same query/body fields the web return routes accept (e.g. Khalti `pidx`, eSewa signed fields).

If the gateway redirects to the web success URL instead, parse query parameters from that URL in the WebView navigation delegate and still call verify.

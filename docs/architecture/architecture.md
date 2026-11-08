# Architecture

## Shop context

Every storefront and API request runs through the `shop` middleware (`IdentifyShop`). The active shop is resolved via `ShopResolver`:

1. Custom domain on the request host (when configured on the shop)
2. `SHOP_DEFAULT_SLUG` from `.env` / `config/shop.php`
3. **Fallback:** first active shop (single-store installs where slug ≠ `default`)

The resolved shop is stored in `ShopContext`, with `$shop` shared to Blade views.

## Themes

Store views extend `resources/views/store/layout.blade.php`, which loads `resources/views/themes/{theme_key}/layout.blade.php` (usually `default`). Branding comes from the `shops` table (colors, logo, fonts).

## Core services

| Service | Role |
|---------|------|
| `CartService` | Dual-mode cart (session / user / device), coupons, merge, summary |
| `ProductRepository` | Catalog queries: featured, by category, search (FULLTEXT), related |
| `OrderService` | `createFromCart`, status state machine, cancel, stock restore, shipping rates |
| `CheckoutService` | Thin wrapper over `OrderService` for web/API controllers |
| `PaymentCompletionService` | Gateway verify/webhook → mark paid (idempotent) |
| `FcmNotificationService` | Firebase HTTP v1 push; prunes invalid device tokens |
| `OrderNotificationService` | Customer order lifecycle emails |
| `AdminPanelNotificationService` | Filament admin bell alerts for staff (orders, cancels, payments) |
| `ShopBrandingService` | Logo/favicon/hero resize specs and optimize-on-save |
| `ShopResolver` | Resolve shop by domain, slug, or single-shop fallback |
| `OrderInvoiceService` | DOMPDF invoices (Filament) |
| `SocialAuthService` | Google account linking |

## Order events

Listeners (sync unless noted; database notifications do not require a queue):

- `OrderPlaced` → customer confirmation email, **admin panel bell notification**, push notification, inventory cache bust
- `OrderStatusUpdated` → customer status email, **admin panel alert** (customer cancel / online payment), push notification

Admin bell notifications (`AdminPanelNotificationService`) go to `super_admin` and `merchant` staff for new orders, customer cancellations, and verified eSewa/Khalti payments. Enable with `php artisan migrate` (creates `notifications` table) and see [admin/admin-guide.md](../admin/admin-guide.md).

Run a queue worker in production if you use queued mail: `php artisan queue:work`.

See [features/orders.md](../features/orders.md) for status machine, API paths, and admin workflow.

## Payment flow

```mermaid
sequenceDiagram
    participant Customer
    participant Store
    participant Gateway as eSewa/Khalti
    Customer->>Store: Checkout
    Store->>Gateway: Initiate payment
    Gateway->>Store: Return / webhook
    Store->>Store: PaymentCompletionService.verify
    Store->>Customer: Order paid
```

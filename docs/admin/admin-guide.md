# Admin guide

## Access

Filament panel: **`/parrot`** (non-obvious path; do not link from the storefront). **`/admin`** returns 404 so scanners and old bookmarks do not reveal the real URL.

Users need `is_admin` or roles such as `super_admin` / `merchant` (see seeders).

### Storefront customers vs staff

The shop and admin share the same session guard. If a **customer** is logged in on the storefront and opens `/parrot`, middleware `EnsureFilamentPanelAccess` logs them out and redirects to the Filament login with a message to use a staff account — instead of returning a 403.

## Demo accounts (after `migrate --seed`)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@bhairav.test | password |
| Marketing | marketing@bhairav.test | password |
| Customer | customer@bhairav.test | password |

## Roles (Shield)

Permissions are generated per resource (e.g. `View:Order`) and custom pages (e.g. `page_SendMobilePush`). Merchants manage products, coupons, and orders for their shop; `super_admin` has broader access.

**Admin hardening:** **CRM → Mobile push** uses Filament Shield page permissions (`HasPageShield`). **Catalog → Coupons** delete actions and coupon edits require the matching Shield abilities — regenerate permissions after upgrades (commands below).

### Marketing role

Users with the `marketing` role can access the Filament panel and:

- **Analytics → Sales analytics** — revenue, order counts, AOV, status breakdown, top products, category chart (set optional **cost price** on products for gross profit).
- **CRM → Contacts** — CRM-style list synced from checkout emails; import via CSV or paste; notes and subscribe/unsubscribe.
- **CRM → Campaigns** — compose branded emails, preview, send synchronously to subscribed contacts (cPanel-friendly, no queue required).
- **CRM → Mobile push** — send promotional FCM notifications to app users (queued; requires `FIREBASE_CREDENTIALS` and `QUEUE_CONNECTION` not `sync`).
- **Sales → Orders** — view-only (no edit) to look up customer orders from a contact.

They cannot create or edit products, categories, or store settings. After adding new marketing resources, run:

```bash
php artisan shield:generate --all --panel=admin --no-interaction
php artisan db:seed --class=ShieldRolesSeeder
```

## Sales analytics & CRM

**Sales analytics** (`/parrot/sales-analytics`) filters by 7 days, 30 days, this month, or a custom range. Revenue counts paid and fulfilled order statuses.

**CRM → Contacts** aggregate customers from orders (auto-sync on checkout) plus manual import. Unsubscribed contacts stay unsubscribed when they place new orders.

**CRM → Campaigns** are draft → prepare recipients (all subscribed contacts) → send. Sending runs in-request with a short pause between messages; check failed counts on the campaign record.

## Team & account management (super admin)

**System → Team & accounts** lets super admins create, edit, and delete user accounts:

| Field | Notes |
|-------|--------|
| **Name / email / phone** | Standard account details |
| **Password** | Required on create; optional on edit (leave blank to keep current) |
| **Panel roles** | `super_admin`, `merchant`, or `marketing` — controls Filament access |
| **Email verified** | Toggle to mark verified without sending email |
| **Storefront access** | **Account disabled (banned)** — blocks login, checkout, and API access; optional staff-only ban note |

Leave panel roles empty for storefront-only customers. Assigning a role also links the user to the current shop (`shop_users` pivot). Use **Create** to add a customer manually when signup fails (set password + mark email verified).

**Ban / disable:** toggle **Account disabled** on edit, or use the row **Disable** action in the list. Banned users are logged out immediately and cannot sign in again until **Re-enable**. Filter the list by **Banned** status to review disabled accounts.

**Safety rules:** you cannot delete your own account or the last remaining super admin. You cannot remove the super admin role from the last super admin.

**Staff login broken after upgrade?** Run:

```bash
php artisan admin:repair-staff --email=admin@bhairav.test
```

This re-applies `is_admin`, email verification, shop link, and `super_admin` role for a seeded staff account.

After upgrading or adding new admin resources, regenerate permissions:

```bash
php artisan shield:generate --all --panel=admin --no-interaction
php artisan db:seed --class=ShieldRolesSeeder
```

## Store settings

Open **Settings → Store settings** in the admin sidebar. For a single shop, you are taken straight to the edit form with tabs:

| Tab | What to configure |
|-----|-------------------|
| **Store** | Name, tagline, **store mode** (full store vs catalog/showcase), **show prices**, live toggle, homepage SEO description, footer text, custom domain (super admin) |
| **Branding** | Logo, favicon, hero image, brand colors, storefront theme |

**Branding image guidelines** (under **Settings → Store settings → Branding**):

| Asset | Recommended size | Notes |
|-------|------------------|--------|
| **Logo** | 280×80 px (wide) | PNG with transparent background; auto-resized to max 400×160 px on save |
| **Favicon** | 64×64 px (square) | Browser tab icon; auto-resized to max 128×128 px |
| **Homepage hero** | 1600×600 px (banner) | Used when no hero carousel slides exist; auto-resized to max 1920×900 px |

Upload JPG, PNG, or WebP (max 5 MB), then click **Save** on the form. Images are optimized automatically when you save.

**Storefront 404?** Ensure **Store is live** is enabled on the Store tab, and that `SHOP_DEFAULT_SLUG` in `.env` matches your shop slug (or rely on single-shop auto-detection).
| **Payments** | eSewa, Khalti, COD toggles; **QR & manual payments** — add multiple methods (bank, eSewa, Khalti, Fonepay, Connect IPS) with QR images, wallet IDs, and bank details |
| **Shipping & contact** | Default flat shipping rate, support email/phone, **WhatsApp for inquiries** (catalog mode), **Social media** URLs (Facebook, Instagram, X, TikTok, YouTube, LinkedIn, WhatsApp) |

**Online payments (eSewa / Khalti):** API keys stay in server `.env`. Toggles only control whether each option appears at checkout.

**QR & manual payments:** Under **Settings → Store settings → Payments**, enable **QR / manual payments** and add one or more methods:

| Method type | What to add |
|-------------|-------------|
| **Bank transfer** | Bank name, account name/number, branch, optional bank QR |
| **eSewa / Khalti / Fonepay / Connect IPS** | Wallet ID or mobile number, optional payment QR image |
| **Other** | Any custom label, QR, and instructions |

Customers see all enabled methods when they choose manual payment at checkout and on the post-order payment instructions page. Orders stay **`pending`** until you **Confirm payment received** under **Sales → Orders**.

Online eSewa/Khalti checkout (automatic verification) still uses API keys in `.env` — the manual eSewa/Khalti entries above are for **scan-and-pay / send-to-number** flows common in Nepal.

**Social media:** Add full profile URLs under **Shipping & contact → Social media**. Empty fields are hidden on the storefront footer; configured links also appear in homepage SEO structured data (`sameAs`).

**Shipping zones:** Province/district rates are under **Settings → Shipping zones** (separate from the flat rate on the Shipping tab).

**Store modes:**

- **Full online store** — cart, checkout, payments, order emails (default).
- **Catalog / showcase** — products and inquiry via WhatsApp or email; cart and checkout are hidden on the **web storefront**. Turn off **Show product prices** for “price on request” sites.

**Flutter app:** Store mode does **not** affect the Android app yet — cart, add-to-cart, and checkout remain available. See [mobile/flutter-integration.md](../mobile/flutter-integration.md).

**Custom domain (super admin):** Set `domain` to `shop.example.com` (no `https://`). Point DNS to this server; the app resolves the shop from the request hostname.

## Content pages

**Settings → Content pages** — About, Privacy, Returns, etc. Published pages appear in the footer and sitemap at `/pages/{slug}`.

## Product catalog (admin)

**Catalog → Categories** — nested categories (parent picker), image, SEO meta.

**Catalog → Products** — full catalog form:

- Short description, compare/cost price (sale badge + mobile **Special offers** when compare price > price), `stock_quantity`, low-stock threshold, track stock, weight, sort order
- Image repeater (drag reorder, alt text, primary flag)
- Tags (create inline)
- Variants with attribute/value selectors and `price_modifier`
- Table: thumbnail, SKU, stock badge (green/yellow/red), active toggle, filters (category, featured, on sale, low stock), bulk activate/deactivate/**put on sale**/**remove sale**/delete

Storefront shop UI: `GET /products` (HTMX filters). API: see [features/catalog.md](../features/catalog.md).

### Mobile catalog API (`on_sale` filter)

The Flutter app **Special offers** row calls `GET /api/v1/products?on_sale=1` (products where `compare_price` > `price`). After upgrading the admin panel, **deploy the latest `nepal-shop` backend** to production so this filter is enforced on the live API — older deployments may ignore `on_sale` and return unfiltered results.

## Coupons

**Catalog → Coupons** — create discount codes (`percentage`, `fixed`, `free_shipping`) with minimum order, usage limits, and optional start/end dates. Codes are shop-scoped and validated by the same rules as the cart API.

Customers apply codes in the **cart drawer** (web) or `POST /api/v1/cart/coupon` (mobile). See [features/cart.md](../features/cart.md).

## Mobile push notifications

**CRM → Mobile push** sends promotional alerts to customers who have the Android app installed (registered FCM device + at least one order at the current shop).

| Field | Purpose |
|-------|---------|
| **Title / body** | Notification text (keep short for Android) |
| **Audience** | All app customers, or customers who ordered within the last N days |
| **Deep link** | Open home, Special offers (`on_sale=1`), Featured products, or a specific product |

Sending dispatches a **queued job** — set `QUEUE_CONNECTION=database` or `redis` on the server and run a queue worker. Test single-user delivery with `php artisan firebase:test-push customer@example.com`.

Order status pushes (checkout + admin status updates) are automatic and separate from marketing pushes.

## Product import & order export

- **Catalog → Products → Import CSV** — columns `name`, `price` (required); optional `slug`, `sku`, `description`, `stock_quantity`, `compare_price`, `category`, `is_active`, `is_featured` (legacy `stock` / `compare_at_price` accepted).
- **Sales → Orders → Export CSV** — all orders for the current shop.

## Orders

**Sales → Orders** — click a row to open the **view** page (summary, line items, shipping address, status history timeline).

| Action | When to use |
|--------|-------------|
| **Update status** | Move order through fulfillment (`pending` → `confirmed` → `processing` → `shipped` → `delivered`); optional note is recorded in history and sent to customer (email + push) |
| **Add admin note** | Private staff note (`admin_notes`); not shown to customers |
| **Print invoice** | Download PDF invoice (DOMPDF) |
| **Confirm COD** | COD order in `pending` → `confirmed` |
| **Cash collected** | After delivery payment → marks paid, moves to `processing` |
| **Confirm payment received** | Bank transfer / manual orders awaiting payment |

**List filters:** order status, payment status, date range. Search by order number or customer email.

**Dashboard widgets:** today's orders + revenue, pending orders count, compact 30-day revenue chart (~260px tall), low stock products, recent orders table. Sales analytics category chart uses the same height cap.

### Admin bell notifications

The **bell icon** in the admin top bar shows database notifications for shop staff (`super_admin` and `merchant` roles). Marketing users do not receive these alerts.

| Event | When it appears |
|-------|-----------------|
| **New order** | Customer completes checkout on the web store or app |
| **Order cancelled** | Customer cancels a pending/confirmed order (web or API) |
| **Payment received** | eSewa or Khalti payment is verified automatically |

Actions you take in the admin panel (confirm COD, update status, confirm bank transfer) do **not** generate duplicate alerts — only customer-facing events do. Click **View order** on a notification to open the order.

Notifications poll every 30 seconds while the admin panel is open. Run `php artisan migrate` after upgrading to create the `notifications` table.

**Not yet included (common in Nepal):** SMS alerts to the shop owner, WhatsApp Business API order pings, or Nepali-language admin UI — these can be added later if needed.

Set **Tracking / courier reference** when editing an order; customers see it on their order page when status is `shipped` or later.

Order numbers use format `ORD-{YEAR}-{6-digit}` (e.g. `ORD-2026-000042`).

See [features/orders.md](../features/orders.md) for API and checkout details.

## Customer accounts (email verification)

**System → Team & accounts** lists staff and customers who have placed orders at the current shop. Super admins see a **Status** column (active / banned) and can filter by banned accounts.

Use **Email verified** on create/edit, or the row **Verify email** action, when a customer cannot receive the OTP or signed link (support cases).

## Marketing unsubscribe

Campaign emails include an unsubscribe link. Customers confirm at `/email/unsubscribe/{token}` (no login required).

## Homepage carousel

**Catalog → Homepage slides** manages the hero carousel at the top of the storefront.

| Field | Purpose |
|-------|---------|
| Internal label | Admin list title only |
| Hero image | Right column image (recommended wide landscape) |
| Eyebrow / Headline / Subtitle | Left column copy |
| Primary & secondary buttons | CTA labels and links (path or full URL) |
| Schedule | Optional start/end; leave empty for always-on when active |
| Priority | Higher `sort_order` shows first when multiple slides overlap |

If no active slides exist, the site uses the **Homepage hero image** from **Store settings → Branding**, then the default static hero.

## Popup ads

**Catalog → Popup ads** — optional full-screen promo on the **homepage only** (`/`). The demo seeder creates a “Weekend sale” popup on `db:seed`. Visitors who see an ad get a seen cookie for `SHOP_POPUP_AD_SEEN_COOLDOWN_DAYS` days (default 7, `.env`). Test in incognito if you already visited the homepage.

## SEO

Edit product SEO fields in the product form **SEO** section (collapsed by default).

# Feature sheet — customer-facing

Use this checklist in proposals. ✅ = included in standard platform. 📱 = mobile app add-on.

## Storefront (web)

| Feature | Status |
|---------|--------|
| Responsive shop (mobile, tablet, desktop) | ✅ |
| Product catalog with categories, search, filters | ✅ |
| **HTMX live catalog** — filter/search without full page reload | ✅ |
| **Price range slider** — drag to filter by NPR range | ✅ |
| Product detail — gallery, variants, stock, add to cart | ✅ |
| Guest cart + login merge | ✅ |
| Coupon codes at checkout | ✅ |
| User accounts — register, login, Google OAuth | ✅ |
| Email verification (OTP) | ✅ |
| Address book (Nepal provinces/districts) | ✅ |
| Order history & cancellation | ✅ |
| SEO — meta tags, sitemap, structured data | ✅ |
| **White-label branding** — logo, colors, fonts, hero slides | ✅ |
| **Catalog-only mode** — showcase without checkout (web) | ✅ |
| Dark / light theme toggle | ✅ |
| Static content pages (About, Privacy, etc.) | ✅ |
| Newsletter / marketing unsubscribe | ✅ |

## Admin panel (`/parrot`)

| Feature | Status |
|---------|--------|
| Product CRUD — images, variants, attributes, tags | ✅ |
| Categories (nested), coupons, shipping zones | ✅ |
| Order management — status, payment, notes | ✅ |
| **Sales analytics** — revenue, AOV, charts | ✅ |
| **CRM** — contacts, email campaigns | ✅ |
| **Mobile push** (FCM) to app users | ✅ |
| Team accounts — roles & permissions (Shield) | ✅ |
| Customer ban / disable | ✅ |
| CSV product import | ✅ |
| Low-stock alerts on dashboard | ✅ |
| Manual payment methods (QR, bank transfer) | ✅ |

## Payments (Nepal)

| Gateway | Status |
|---------|--------|
| eSewa | ✅ |
| Khalti | ✅ |
| Cash on delivery | ✅ |
| Manual / QR (admin-configured) | ✅ |

## REST API (`/api/v1`)

| Feature | Status |
|---------|--------|
| Auth — login, register, Google, OTP reset | ✅ |
| Catalog — products, categories, filters, search | ✅ |
| Guest cart (`X-Device-Id`) + merge on login | ✅ |
| Checkout, orders, payment verify | ✅ |
| Profile, addresses, FCM device tokens | ✅ |
| Public settings / shop branding for apps | ✅ |
| Rate limiting & Sanctum token security | ✅ |

## Android app 📱

| Feature | Status |
|---------|--------|
| Branded build (name, icon, API URL) | 📱 |
| Catalog, filters, cart, checkout | 📱 |
| eSewa / Khalti in WebView + verify | 📱 |
| Push notifications (order updates) | 📱 |
| Runtime theme from API | 📱 |
| **Catalog-only mode on app** | 🔜 Planned (web only today) |

## Operations & security

| Feature | Status |
|---------|--------|
| Health check (`/health`) | ✅ |
| Redis-ready caching (catalog, homepage) | ✅ |
| CSRF, CSP headers, API input sanitization | ✅ |
| Payment webhook verification | ✅ |
| Docker / Dokploy / cPanel deployment guides | ✅ |

## Recent storefront polish (June 2026)

- Single search on catalog page (no duplicate header search)
- Streamlined header navigation (no redundant Shop button)
- Category nav hidden where duplicate (home grid, catalog sidebar)
- Instant category title sync when filtering
- Professional dual-handle price filter (slider-only UI)
- Reduced duplicate CTAs on homepage and product detail

---

*For technical detail see [../docs/README.md](../docs/README.md).*

# White-label ecommerce platform — overview

## One-line pitch

**Your brand, your domain, your catalog** — a full online store with admin panel, Nepal payment gateways (eSewa, Khalti), and an optional Android app, deployed on your server or ours.

## What’s included

| Component | Technology | Client-facing |
|-----------|------------|---------------|
| **Web storefront** | Laravel 13, Blade, HTMX, Tailwind | SEO-friendly shop, cart, checkout |
| **Admin panel** | Filament 4 at `/parrot` | Products, orders, CRM, analytics |
| **REST API** | `/api/v1` (Sanctum) | Powers mobile app & integrations |
| **Android app** (optional) | Flutter | Branded APK pointing at client API |
| **Payments** | eSewa, Khalti, COD, manual QR/bank | Configured per shop in admin |

## White-label capabilities (no custom code required)

- Shop name, tagline, logo, favicon, colors, fonts
- Theme selection (`default`, `modern`, `minimal`)
- Hero carousel, popup ads, static pages (About, Terms, etc.)
- **Store mode:** full ecommerce or catalog-only (inquiry / WhatsApp)
- Custom domain per deployment (`shop.client.com` → resolves shop)
- Multi-role staff: super admin, merchant, marketing

## Deployment model (recommended today)

**One installation per client** — own VPS, cPanel, or Docker (Dokploy):

- Isolated database and files
- Client owns domain and data
- You deliver: deploy, branding, training, optional app build
- Updates: managed hosting contract or release packages

> **Note:** The codebase supports multiple `shops` in one database (domain/slug resolution), but **productized multi-tenant SaaS** (self-signup, billing, platform dashboard) is not included out of the box.

## Ideal customers

- Retailers in Nepal (physical + online)
- Gaming, electronics, fashion, grocery, specialty stores
- Agencies reselling “your store in 2–4 weeks”
- Businesses needing **local payments** + **own domain** + **admin CRM**

## Differentiators vs Shopify / WooCommerce

| | This platform | Shopify / Woo |
|--|---------------|---------------|
| **Data ownership** | Client server / your hosting | Platform-hosted or self-hosted WP |
| **Nepal payments** | eSewa, Khalti native | Plugins / manual setup |
| **Mobile app** | Optional Flutter (your API) | Separate product / plugins |
| **Admin CRM** | Built-in campaigns, contacts, push | Apps / plugins |
| **Customization** | Full Laravel source access | Theme / plugin ecosystem |

## Optional add-ons (quoted separately)

- Custom theme or vertical demo (e.g. pharmacy, restaurant)
- Extra payment gateway
- iOS app
- ERP / accounting integration
- Multi-warehouse, B2B pricing, subscriptions
- Managed hosting & SLA

## Repositories

| Repo | Role |
|------|------|
| [opentechnepal/nepalshop](https://github.com/opentechnepal/nepalshop) | Web + admin + API |
| [opentechnepal/nepal_shop_app](https://github.com/opentechnepal/nepal_shop_app) | Flutter Android client |

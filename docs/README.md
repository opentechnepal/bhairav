# Bhairav Pet Products — documentation

Last updated: 2026-11-09

Documentation index for the **Bhairav Pet Products** storefront (Banepa, Kavre, Nepal):
pet supplies, vet care, boarding and training.

This repo is built on the **Nepal Shop** white-label commerce platform. Deep platform
docs below were written for the upstream product and still describe its internals
correctly; brand-specific direction lives in [BRAND-UI.md](BRAND-UI.md).

**Selling / quotes:** [../commercial/README.md](../commercial/README.md) — packaging, feature sheet, quote template.

**Not the Flutter app.** Mobile client: [opentechnepal/nepal_shop_app](https://github.com/opentechnepal/nepal_shop_app) (separate repository).

---

## Demo storefronts (web)

| Document | Description |
|----------|-------------|
| [CHANGELOG.md](CHANGELOG.md) | Recent platform changes |
| [**commercial/**](../commercial/README.md) | **Sales & quotes** — white-label packaging, feature sheet, handoff |
| [**BRAND-UI.md**](BRAND-UI.md) | **Bhairav brand direction** — palette, typography, page-by-page UI |
| [**CLIENT-TODOS.md**](CLIENT-TODOS.md) | **Outstanding client content** — assets, contact, photography, copy |
| [demos/gaming-storefront.md](demos/gaming-storefront.md) | Legacy upstream demo notes (Nepal Shop / Game Zone seed data) |
| [demos/game-branch.md](demos/game-branch.md) | Legacy upstream branch notes (animation polish, cart, filters) |

---

## Getting started (new developers)

| Document | Description |
|----------|-------------|
| [**getting-started/ONBOARDING.md**](getting-started/ONBOARDING.md) | **Start here** — setup, web + Flutter basics, glossary |
| [getting-started/FIRST-TASKS.md](getting-started/FIRST-TASKS.md) | First-week learning tasks in order |
| [getting-started/COMPONENT-GUIDE.md](getting-started/COMPONENT-GUIDE.md) | Blade components, HTMX, buttons |
| [getting-started/KNOWN-ISSUES.md](getting-started/KNOWN-ISSUES.md) | Open bugs and gaps |

---

## Architecture

| Document | Description |
|----------|-------------|
| [architecture/architecture.md](architecture/architecture.md) | Shop context, themes, services, payment flow |

---

## Features (storefront & business logic)

| Document | Description |
|----------|-------------|
| [features/catalog.md](features/catalog.md) | Product catalog (API, admin, HTMX shop) |
| [features/cart.md](features/cart.md) | Dual-mode cart, coupons, drawer, Flutter guest carts |
| [features/orders.md](features/orders.md) | Checkout, order lifecycle, HTMX web flow, FCM |
| [features/payments.md](features/payments.md) | eSewa, Khalti, COD, webhooks |
| [features/authentication.md](features/authentication.md) | Breeze web, Sanctum mobile, OTP, email verification |
| [features/seo.md](features/seo.md) | Storefront SEO, sitemap, robots |

---

## API (mobile & integrations)

| Document | Description |
|----------|-------------|
| [api/api.md](api/api.md) | REST API reference (`/api/v1`) |
| [api/openapi.yaml](api/openapi.yaml) | OpenAPI 3.1 spec |

---

## Mobile (Flutter — separate repo)

Optional Android client: **[github.com/opentechnepal/nepal_shop_app](https://github.com/opentechnepal/nepal_shop_app)**. These docs describe API integration only.

| Document | Description |
|----------|-------------|
| [mobile/flutter-integration.md](mobile/flutter-integration.md) | Integration status, store mode gap, deploy notes |
| [mobile/flutter-app-prompt.md](mobile/flutter-app-prompt.md) | Copy-paste Cursor prompt for Flutter app |

---

## Admin (Filament)

| Document | Description |
|----------|-------------|
| [admin/admin-guide.md](admin/admin-guide.md) | CRM, team accounts, notifications, QR/manual payments, branding |

---

## Deployment & operations

| Document | Description |
|----------|-------------|
| [**deployment/production-checklist.md**](deployment/production-checklist.md) | **Deploy + security quick reference** |
| [deployment/deployment-cpanel.md](deployment/deployment-cpanel.md) | cPanel zip upload (live: ingcokathmandu.com) |
| [deployment/deployment.md](deployment/deployment.md) | VPS / nginx overview |
| [deployment/deployment-dokploy.md](deployment/deployment-dokploy.md) | Coolify / Dokploy Docker — live gaming demo [ecom.codenepal.xyz](https://ecom.codenepal.xyz) |

---

## Security

| Document | Description |
|----------|-------------|
| [security/security.md](security/security.md) | Production hardening, webhooks, headers |
| [security/security-audit-api.md](security/security-audit-api.md) | API rate limits, Sanctum, SQL/mass-assignment audit |

---

## Development (AI / IDE)

| Document | Description |
|----------|-------------|
| [development/cursor-rules.md](development/cursor-rules.md) | Cursor rules location in monorepo workspace |

---

## Quick links by role

| Role | Read first |
|------|------------|
| Gaming demo / first look | [demos/gaming-storefront.md](demos/gaming-storefront.md) |
| New developer | [getting-started/ONBOARDING.md](getting-started/ONBOARDING.md) → [getting-started/FIRST-TASKS.md](getting-started/FIRST-TASKS.md) |
| Deploy to cPanel | [deployment/production-checklist.md](deployment/production-checklist.md) → [deployment/deployment-cpanel.md](deployment/deployment-cpanel.md) |
| Mobile developer | [api/api.md](api/api.md) → [mobile/flutter-integration.md](mobile/flutter-integration.md) |
| Shop admin / merchant | [admin/admin-guide.md](admin/admin-guide.md) |
| Security review | [security/security.md](security/security.md) → [security-audit-api.md](security/security-audit-api.md) |

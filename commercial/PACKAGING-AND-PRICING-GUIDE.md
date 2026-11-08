# Packaging & pricing guide (internal)

Use this to scope quotes and avoid scope creep. **Adjust NPR/USD amounts for your market** — placeholders below.

## Standard tiers

### Starter — Web + Admin + API

**Includes:**
- Deploy on client domain (or subdomain on your hosting)
- Filament admin at `/parrot`
- Branding: logo, colors, fonts, hero slides (client provides assets or you source stock)
- Up to **X** categories / **Y** products seeded or imported (define in quote)
- eSewa + Khalti + COD configuration (client merchant accounts)
- 1 training session (1–2 hours) for merchant staff
- 30 days bug-fix warranty on delivered scope

**Does not include:**
- Android app
- Custom theme development from scratch
- Content writing / product photography
- Ongoing hosting (unless separate retainer)

---

### Pro — Starter + Android app

**Everything in Starter, plus:**
- White-label Flutter APK (app name, icon, `API_BASE_URL`)
- Firebase FCM setup for push notifications
- Play Store submission **or** sideload distribution (specify in quote)
- App rebuild when API contract changes (define # of updates in warranty)

---

### Enterprise — Custom

**Quoted per SOW:**
- Custom theme / vertical (e.g. B2B, multi-location)
- Additional payment gateways
- Integrations (ERP, SMS gateway, accounting)
- Managed hosting + SLA (uptime, backups, updates)
- iOS app

## Customization boundaries

| In scope (Starter) | Out of scope / paid extra |
|--------------------|---------------------------|
| Logo, colors, fonts, footer text | Fully custom Figma → Blade rebuild |
| Theme key: default / modern / minimal | New theme from scratch |
| Hero slides & popup via admin | Animated marketing microsites |
| Catalog-only vs full store (admin) | Marketplace (multi-vendor) |
| CSV product import | Migration from Shopify/Woo (quoted) |
| 2 rounds of copy tweaks on homepage | Unlimited design revisions |

## Typical timeline

| Phase | Duration |
|-------|----------|
| Discovery + asset collection | 3–5 days |
| Deploy + branding + seed | 3–7 days |
| Payment gateway test transactions | 2–3 days |
| Training + handoff | 1 day |
| Android app (Pro) | +5–10 days |

## Hosting options to quote

1. **Client-owned** — cPanel/VPS; you deploy once + docs
2. **Your managed VPS** — monthly fee includes updates, backups, SSL
3. **Dokploy/Docker** — see [../docs/deployment/deployment-dokploy.md](../docs/deployment/deployment-dokploy.md)

## Maintenance retainer (optional)

- Security updates (Laravel, dependencies)
- `php artisan migrate` on releases
- Uptime monitoring
- N hours/month small changes

## Red flags — decline or price high

- “Like Amazon but cheaper by Friday”
- No payment merchant accounts ready
- Unlimited custom features for fixed low price
- Shared server with unrelated client data without isolation

## Reference links for proposals

- Feature list: [FEATURES-SHEET.md](FEATURES-SHEET.md)
- Handoff checklist: [ONBOARDING-HANDOFF.md](ONBOARDING-HANDOFF.md)
- Quote skeleton: [QUOTE-TEMPLATE.md](QUOTE-TEMPLATE.md)

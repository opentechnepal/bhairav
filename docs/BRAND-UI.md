# Bhairav Pet Products — UI rebrand plan

Status: in progress · base: Nepal Shop / Game Zone ecommerce codebase · repo: `pet_products_store`

## Why this document

This is a complete, working ecommerce product. It started as a **gaming** storefront:
dark-only theme, animated grid mesh, scanline overlay, neon glows, glitch hovers.
A pet-care client needs a different emotional register — **warm, trustworthy, physical,
a little bold**. This document is the single reference for what changes and what does not.

The mobile apps are out of scope for now. They keep working against `/api/v1`; branding
reaches them through `GET /api/v1/shop`.

## Brand

From the client-supplied crest (crimson bat + condensed wordmark):

| Token | Hex | Where |
|---|---|---|
| Crimson | `#C8102E` | primary buttons, links, badges, active states |
| Charcoal | `#1D1D1D` | footer, dark surfaces, type |
| Brass | `#B8862F` | small accents, badges, highlights |
| Ivory | `#FBF8F5` | page background (light theme) |
| Warm grey | `#6F625B` | secondary text |

Rules:

- **Light is the default theme.** Dark remains available through the toggle.
- Crimson on charcoal is decorative only — never body text (contrast ≈ 4:1).
- Headings use **Oswald** (condensed, echoes the wordmark). Body stays Figtree.
- Corners rounded-xl, shadows soft. **No glow, no mesh, no scanlines, no glitch.**

Assets:

- `public/images/bhairav-mark.svg` — crest, used for favicon and the header.
- `public/images/bhairav-logo.svg` — stacked lockup for email and auth screens.
- **TODO (client):** original vector SVGs. Current files are placeholders drawn from the
  supplied raster. Replace 1:1, no code change needed.

## Page-by-page direction

### Header
Crest + stacked `BHAIRAV` / `PET PRODUCTS`. Search in the centre on desktop.
Category strip for dog / cat / bird / fish / small animal. Cart and account on the right.
Thin charcoal announcement bar above: opening hours, Kathmandu delivery, COD.
Already implemented: crest + two-line wordmark, `logo-glow-ring` removed.

### Home
1. **Hero** — real pet photography (client asset), headline in Oswald, crimson CTA.
2. **Trust row** — Kathmandu delivery, cash on delivery, vet on call.
3. **Category tiles** — six pet categories with imagery, not icons-only.
4. **Featured / on sale** — existing components, new palette.
5. **Services band** — Vet clinic, Boarding, Training, Puppies. Enquiry CTA (WhatsApp /
   contact), not cart. This is what separates the brand from a shop-only demo.
6. Testimonials + newsletter (existing marketing tables).
7. Footer — contact, hours, delivery zones, payment methods, legal pages.

### Catalog
Warm ivory, clean white cards, no neon. Filters: category, price slider, in-stock,
on-sale, sort. Chips for active filters. Empty states with helpful copy.

### Product detail
Gallery left, details right. Variants (weight / size) as chips. Stock state,
delivery estimate, "Add to cart". Accordion: description, feeding guide, shipping.
Related products. For non-purchasable items: enquiry button instead of cart.

### Cart / checkout
Step indicator, clean address form, delivery zone select, payment choice
(eSewa / Khalti / COD / bank), sticky order summary. Confirmation with next steps.

### Auth
Brand panel (crimson → charcoal gradient) with crest, form on the right.
No gaming effects.

### Admin
Filament crimson, brand name "Bhairav Pet Products". Staff manage products, orders,
customers, marketing, pages.

### Mobile
44px tap targets, condensed header (crest + short wordmark), sticky add-to-cart,
drawer cart. No heavy decorative backgrounds on small screens.

## Execution checklist

Done:

- [x] Palette tokens rewritten in `resources/css/app.css` (light + dark).
- [x] Default theme light; `color-scheme` corrected in both layouts.
- [x] `gaming-mesh-bg` and `scanline-overlay` removed from layouts.
- [x] Header crest + stacked wordmark; gaming glow class removed.
- [x] Footer switched to brand charcoal gradient.
- [x] Oswald loaded and mapped to `--shop-font-display`.
- [x] Seeded brand: name, tagline, SEO description, palette, support contact, socials.
- [x] Admin panel brand name + crimson.
- [x] `APP_NAME`, mail fallbacks, auth brand partial, popup-ad copy de-gamed.
- [x] README rewritten for Bhairav (stack, setup, modes, brand tokens).
- [x] Two real bugs fixed: `/sitemap.xml` parse error, guest cart merged into the
      wrong shop on tenant domains.

Remaining:

- [ ] Home page: hero, trust row, services band (Vet / Boarding / Training / Puppies).
- [ ] Product detail: feeding-guide accordion, delivery estimate copy.
- [ ] Announcement bar (hours + delivery + COD).
- [ ] Residual gaming CSS: `logo-glow-ring`, `sale-spotlight-spin`, glitch keyframes.
- [ ] Replace placeholder crest with client SVGs.
- [ ] Client content: real photos, address, phone, socials, legal text.
- [ ] Remaining pre-existing test failures (see KNOWN ISSUES).
- [ ] CI triggers on the working branch, not only `main`.
- [ ] `.htaccess`: HTTPS redirect, gzip, `no-store` for `/api/*`.

## Out of scope (this pass)

- Mobile app UI.
- Booking engine for boarding/training, puppy enquiry model.
- New payment gateways.
- Any change to checkout, stock or pricing logic.

## Verification

- `php artisan test` for the storefront paths.
- Browse `/`, `/products`, one product, `/cart`, `/checkout`, `/login` on the lerd site.
- No occurrences of "Nepal Shop", "Nepal Game Zone", "gaming-mesh", "scanline".
- Screenshots: desktop home, mobile home, product detail, checkout.
- Lighthouse on home + product page after real assets land.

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
- [x] Home page: brand hero fallback, two doors (supplies / care), services band
      (Vet / Boarding / Training / Puppies), editorial section headings.
- [x] Product detail: variant chips, stock state, delivery estimate, feeding-guide
      and shipping accordions, related products.
- [x] Announcement bar (Banepa · hours · valley delivery · COD).
- [x] Residual gaming CSS removed: mesh, scanline, `logo-glow-ring`,
      `sale-spotlight-spin`, glow/glitch keyframes; useful ticker/stock/popup
      components kept and recoloured.
- [x] Test suite green (279 tests) and guest-cart session behaviour verified.
- [x] Branded error pages (403 / 404 / 419 / 500 / 503).
- [x] Email templates use the crimson palette and Bhairav fallbacks.
- [x] Runtime `.env` uses `APP_NAME="Bhairav Pet Products"` and `bhairav-session`.
- [x] Content pass: pet parent/subcategory taxonomy, desktop/mobile main nav,
      assurance band, brands strip, FAQ, and About / Delivery & returns / Contact pages.

### Design language v1 (`bhairav-design-language.md`)

- [x] Surface language replaced: opaque cards, hairline borders, neutral shadows.
- [x] No gradients on text, badges, buttons or cards (auth panel + footer band only).
- [x] No glow / tinted shadows / shine sweeps / looping animations.
- [x] Dark theme is warm charcoal (`#161213` family), not blue-black; sale badges
      switch to crimson in dark.
- [x] Sentence-case Oswald headings; Figtree body/UI; label tracking capped at .12em.
- [x] Product card: 4:3 media, `Save Rs. X` line, solid `SALE` badge, flat 44px CTA.
- [x] Product detail: shared price block, stock dots, themed variant chips/accordions.
- [x] Catalog: solid active chips, token-filter sidebar, crest empty state.
- [x] Cart / checkout / auth: token inputs, flat buttons, styled checkout steps.
- [x] Static ticker (no marquee), restyled sale spotlight and opaque popup ad.
- [x] Test suite green (280 tests), Pint clean, PHPStan baseline green.
- [x] Screenshots captured in light + dark: home (desktop/mobile), product, checkout, admin.

### Motion layer (`bhairav-animations.md`)

- [x] One shared `resources/js/animations.js` rAF loop; no GSAP/Lenis/Framer added.
- [x] Section reveals + heading mask, re-initialised after HTMX swaps.
- [x] 3px crimson scroll progress bar; back-to-top after 600px.
- [x] Hero entrance choreography + crest parallax (brand-hero fallback).
- [x] Scroll mascot: runs across the bottom, flips on scroll-up, sits after 250ms,
      sleeps after 4s; 48px on mobile and only visible while scrolling.
- [x] Fly-to-cart uses a transform-only curved path; cart badge pulse.
- [x] Category crest wiggle on fine-pointer hover; nav dropdowns remain CSS-only.
- [x] Cart drawer / toast timing aligned; order confirmation check draws once.
- [x] `prefers-reduced-motion` disables all of it (mascot sits still, content visible).
- [x] No scroll-aware video enabled — gated on a client-supplied clip.

Storefront decisions for import-led retail:

- Sale badge says **SALE**, not a percentage. The exact `Save Rs. X` line is the
  trusted savings signal; percentage anchoring reads like imported-goods hype.
- Product cards show only scarcity (`Only N left`) and sold-out states, not a generic
  `In stock` on every tile. Imported stock is the real risk, so the signal is reserved
  for the cases that change a buying decision. Product detail keeps the full status.

Remaining:

- [ ] Replace placeholder crest with client SVGs (`public/images/bhairav-*.svg`).
- [ ] Client content: real photos, Banepa address, phone, opening hours, socials,
      legal text (all marked `TODO(client)` in the repo).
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
- Screenshots: desktop + mobile, light + dark for home, product detail and checkout;
  admin dashboard checked in both themes.
- Lighthouse on home + product page after real assets land.
- Current Lighthouse (home + product): 100 accessibility, 100 best practices, 100 SEO.

## Static analysis baseline

`phpstan.neon` includes `phpstan-baseline.neon`. The baseline quarantines the
pre-existing level-5 findings (mostly Filament/Livewire dynamic properties) so CI
stays green while every **new** error still fails the build.

Rules:

- **Never regenerate the baseline to make a new error pass.** That is how a real
  type error reaches checkout unnoticed.
- Regenerate only when intentionally deleting dead code or fixing old entries.
- **Ratchet down:** when you touch a file for a real change, fix that file's
  baseline entries and regenerate, so the baseline shrinks over time.
- Keep level 5. Do not lower the level to hide findings.
- Apply the same baseline workflow in upstream `nepal-shop` when that repo is
  next touched, so both baselines stay comparable.


---

## Design language v2 — "Playful Companion" (supersedes v1 palette/type rules)

The client asked for a friendlier, pet-store feel. v2 keeps the crest and crimson
but replaces the serious editorial wrapper. Where v1 and v2 disagree, **v2 wins**.

| Layer | v1 | v2 |
|---|---|---|
| Display type | Oswald (condensed) | **Fredoka** (rounded, 400–700) |
| Body type | Figtree | **Nunito** (400–800) |
| Page background | `#FBF8F5` ivory | `#FFF8F0` warm cream |
| Dark background | `#161213` | `#1B1618` |
| Primary | `#C8102E` | `#D91E36` (seeder + live shop row) |
| Accent (text-safe) | `#B8862F` brass | `#B26A00` amber |
| Accent fills (new) | — | `--fun-mango`, `--fun-teal`, `--fun-sky`, `--fun-pink` |
| Cards | 12px radius | 26px (`--r-card`) |
| Buttons | 10px radius | **pill**, clay edge (`0 3px 0`), press squish |
| Badges | square-ish | **sticker pills**, rotated −6° |
| Ticker | text strip | sticker pills |
| Categories | plain circles | coloured rings, tinted fills, bouncy hover |
| Footer | flat, gradient removed | rounded top, paw bullets |
| Gradients | banned | **soft radial blobs allowed** (hero only), still no neon/glow/glass |

### Sample imagery (no client photos yet)

`public/images/playful/` holds hand-built SVGs: `paw`, `dog`, `cat`, `bird`, `fish`,
`bone`. They are used as **CSS masks** (`.fun-pet-*`), so one file works in both
themes — the mask is tinted by `--fun-ink` in light and `--shop-text` in dark.

Placeholders are no longer an 8% crest watermark:
- Product cards / gallery: pastel tint (`fun-tint-1..4`, picked by `product.id % 4`)
  plus a category silhouette (dog/cat/bird/fish, paw fallback).
- Category circles: same silhouettes inside the coloured rings.

Real photos drop in unchanged — the placeholder only renders when no image exists.

### Rules that still hold

- Accents are **fills behind dark text**, never body copy (contrast).
- Light is default; dark is adapted, not inverted blindly (hero eyebrow has its own dark colours).
- No checkout/API/HTMX behaviour changes; partial ids untouched.
- Reduced motion: wiggle, lift, squish and blob motion all disabled.

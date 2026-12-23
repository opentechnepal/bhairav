# Changelog

## 2026-12-23 — Warm Nepal Pet-Store Overhaul & `opentechnepal/bhairav` Release

### Visual & Brand Overhaul
- **Color-blocked Hero Slider:** Vibrant 3-tone hero carousel (Berry-Terracotta, Himalayan Forest Teal, Spiced Honey-Cocoa) with marigold-gold CTAs, straightened white photo frame with `★ Trusted in Nepal` badge, and integrated bottom controls.
- **Shop by Pet Bento Cards:** Replaced empty grey category circles with 4 pastel department cards (`Dogs`, `Cats`, `Birds & Small Pets`, `Fish & Aquarium`).
- **Product Cards & Clarity:** Removed broken scroll-reveal opacity/clip-mask washout; elevated product cards into crisp white rounded containers with baseline-aligned `Add to cart` buttons.
- **De-gaming Cleanup:** Warm apricot/sand announcement bar, pastel ticker & popup-ad badges (`Special offer`), renamed `gaming-effects.css` → `storefront-effects.css`, removed red laser scroll bar and redundant under-hero assurance cards, replaced Breeze logo SVG.
- **Brand Assets & Mascot:** Redesigned `bhairav-mark.svg` and `bhairav-logo.svg` into a warm crimson paw emblem; upgraded all 4 poses of the scroll-driven golden-honey puppy mascot.

### Features & Bug Fixes
- **Backend-Managed Floating WhatsApp FAB:** Added bottom-right `.whatsapp-fab` powered by Filament `Shops → Shipping & Contact → WhatsApp contact number` (`inquiry_whatsapp`) with Nepal `977` auto-prefixing (`WhatsappContactFabTest`).
- **Catalog & Product Detail:** Wired `on_sale=1` filter end-to-end with sidebar toggle + removable active chip; fixed HTMX pagination swap target; fixed multi-attribute variant selection and out-of-stock button sync; contextualized Feeding Guide vs. Care & usage guide.
- **Checkout, Account & Dark Mode:** Fixed broken `route('shop.index')` links (`→ products.index`); added inline validation + Nepal phone/ward hints + saved-address auto-uncheck in checkout; deduplicated flash banners; unified auth screens to Fredoka/Nunito; fixed dark-mode tokens across order timeline, cancel dialog, manual payments, social links, and static pages.

---

## 2026-06-30 — Storefront UX polish & commercial docs

### Storefront

- **Search:** Hide header search on `/products`; catalog hero search is the single search on that page.
- **Header:** Remove redundant “Shop” button; category pills hidden on home (category grid) and catalog (sidebar filters).
- **Homepage:** Remove duplicate “View all” on Special offers (sale spotlight CTA remains); remove duplicate shipping/payment line from hero slides (deals ticker covers it).
- **Product detail:** Remove duplicate category badge when breadcrumb already shows category.
- **Cart drawer:** Hide “View full cart” when drawer opened from cart page.
- **Catalog filters:** Custom dual-handle **price range slider** (replaces broken overlapping native range inputs); applies on release; “Clear price filter” when active.
- **Catalog UX:** Instant category title + sidebar active state on filter click (before HTMX completes); confirm from server on swap.

### New files

- `resources/js/price-range-filter.js` — price slider logic
- `commercial/` — sales & quote materials for white-label clients

### Docs

- Updated `docs/features/catalog.md`, `COMPONENT-GUIDE.md`, `KNOWN-ISSUES.md`, `game-branch.md`
- Added `docs/CHANGELOG.md`, `commercial/README.md`

---

## 2026-06-10 — `game` branch push

- Animation polish, cart/toasts, in-stock filter, admin redirects
- Flutter `game` branch pairing documented

See [demos/game-branch.md](demos/game-branch.md) for detail.

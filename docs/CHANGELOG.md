# Changelog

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

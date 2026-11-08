# Product catalog

Last updated: 2026-06-30

Full product system: nested categories, variants with attributes, tags, Filament admin, REST API, and HTMX storefront.

## Data model

| Table | Purpose |
|-------|---------|
| `categories` | Nested tree (`parent_id`), image, SEO, soft deletes |
| `products` | Pricing, `stock_quantity`, `track_stock`, `compare_price`, tags, soft deletes |
| `product_images` | Gallery with `sort_order`, `is_primary`, `alt_text` |
| `product_variants` | SKU, `price_modifier`, `stock_quantity`, attribute links |
| `product_attributes` / `product_attribute_values` | e.g. Color → Red |
| `product_variant_attributes` | Variant ↔ attribute value pivot |
| `tags` / `product_tags` | Product tagging |

`cost_price` and `low_stock_threshold` are **never** exposed in API responses.

## API (`/api/v1`)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/products` | Paginated (15/page). Filters: `q`, `category` (slug), `min_price`, `max_price`, `tag`, `in_stock`, `featured`, `on_sale`, `sort` (`newest`, `price_asc`, `price_desc`, `popular`) |
| GET | `/products/featured` | Featured products (`?limit=12`) |
| GET | `/products/{slug}` | Detail with images, variants, attributes, tags |
| GET | `/categories` | Top-level categories with nested `children` |
| GET | `/categories/{slug}/products` | Paginated products in category (same filters as list) |

### Product JSON shape (summary)

```json
{
  "id": 1,
  "name": "Chiura (Beaten Rice) 1 kg",
  "slug": "chiura-1kg",
  "description": "...",
  "short_description": null,
  "sku": "NS-CHIURA1KG",
  "price": 180,
  "compare_price": 220,
  "discount_percentage": 18,
  "in_stock": true,
  "stock_quantity": 120,
  "is_featured": true,
  "primary_image": { "url": "...", "alt": "..." },
  "images": [{ "url": "...", "alt": "...", "sort_order": 0 }],
  "category": { "id": 1, "name": "Groceries", "slug": "groceries" },
  "tags": [{ "name": "Organic", "slug": "organic" }],
  "variants": [{
    "id": 2,
    "sku": "CH-L",
    "price": 200,
    "price_modifier": 20,
    "final_price": 200,
    "in_stock": true,
    "attributes": [{ "name": "Size", "value": "Large" }]
  }],
  "meta": { "title": "...", "description": "..." }
}
```

`stock_quantity` is omitted when `track_stock` is false. Search uses MySQL FULLTEXT on `name`, `description`, `sku`.

## Web storefront

| Path | Description |
|------|-------------|
| `GET /products` | Shop index with HTMX filter sidebar (price slider, category, tags, in-stock, sort) |
| `GET /products/{slug}` | Product detail — CSS gallery, variant selector, add-to-cart |
| `GET /products/{slug}/variant` | HTMX partial for variant price/stock |

Views live under `resources/views/shop/`. Reusable card: `resources/views/partials/product-card.blade.php`.

### Header & search (June 2026)

- **Catalog page (`/products`):** Header search is hidden; the **catalog search hero** is the only search field.
- **Other pages:** Header search remains available (desktop + mobile row).
- **Category pills** in the header are hidden on **home** (category grid below) and **`/products`** (sidebar category list).

### Price filter (sidebar)

- Dual-handle **price range slider** in `shop/partials/filters-panel.blade.php`
- JS: `resources/js/price-range-filter.js` — drag handles, live NPR summary, applies filter on release via HTMX form submit
- Hidden `min_price` / `max_price` inputs; **Clear price filter** when range is narrowed
- Without JavaScript: price query params still work via URL (`?min_price=&max_price=`)

### Category title sync

- Clicking a category updates `#catalog-page-title` and sidebar active state **immediately** (before HTMX completes)
- Confirmed from `#shop-catalog` `data-title` after swap — see `shop/index.blade.php`

### In-stock filter (`game` branch)

Query param: `in_stock=1` (omit to show all).

The sidebar toggle is **not** a plain link inside the price form. `shop/index.blade.php` handles `[data-filter-stock-toggle]` clicks with `htmx.ajax()` (`push: true`). The swapped `#shop-catalog` fragment includes `data-in-stock` so `syncShopFilterHighlights()` can sync checkbox state after each swap.

See [game-branch.md](../demos/game-branch.md) and [COMPONENT-GUIDE.md](../getting-started/COMPONENT-GUIDE.md#in-stock-filter-game-branch).

### On-sale filter (API + mobile)

Query param: `on_sale=1` returns products where `compare_price` > `price` (same rule as the admin **On sale** table filter). Used by the Flutter **Special offers** row (`GET /api/v1/products?on_sale=1`).

## Filament admin

**Catalog → Categories** — parent picker, image, SEO fields.

**Catalog → Products** — full form (tags, image repeater with drag reorder, variant builder with attribute selectors). Set **compare price** above **price** for sale badges and the mobile **Special offers** list (`on_sale=1`). Table: thumbnail, stock badge (green/yellow/red), filters (category, active, featured, **on sale**, low stock), bulk activate/deactivate/**put on sale**/**remove sale**/delete.

**Catalog → Coupons** — shop-scoped discount codes (`percentage`, `fixed`, `free_shipping`) with usage limits and optional schedule. See [cart.md](cart.md) for API apply/remove.

**CSV import** columns: `name`, `price` (required); optional `slug`, `sku`, `description`, `stock_quantity`, `compare_price`, `category`, `is_active`, `is_featured`. Legacy `stock` / `compare_at_price` still accepted.

## Repository

`App\Repositories\ProductRepository` — `featured()`, `byCategory()`, `catalog()`, `search()`, `related()`, `findBySlug()`.

See [api/api.md](../api/api.md) for curl examples and [admin/admin-guide.md](../admin/admin-guide.md) for operator workflows.

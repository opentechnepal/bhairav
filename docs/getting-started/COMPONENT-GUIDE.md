# Component & UI patterns (web)

Short reference for Blade components and HTMX. Read this before copying patterns from random views.

---

## 1. Blade components (`resources/views/components/`)

Reusable UI pieces. Use with `<x-name>`:

```blade
<x-button type="submit" variant="primary" size="sm">Save</x-button>
<x-product-card :product="$product" />
```

| Component | File | Use for |
|-----------|------|---------|
| `x-button` | `button.blade.php` | Styled buttons |
| `x-product-card` | `product-card.blade.php` | Grid item on homepage/shop |
| `x-product-add-to-cart` | `product-add-to-cart.blade.php` | Add to cart form |
| `x-badge` | `badge.blade.php` | Sold-out / generic labels |
| `.badge-sale` | `app.css` | Discount pill on product images (`22% OFF`, gradient + glow) |

---

## 2. The `x-button` disabled trap (important!)

**Wrong** — button stays disabled even when `$canAdd` is true:

```blade
{{-- Do NOT rely on $attributes->has('disabled') inside the component --}}
<x-button :disabled="!$canAdd">
```

**Right** — `button.blade.php` declares `'disabled' => false` in `@props` and uses `$disabled` directly.

When adding new boolean props to components, always add them to `@props` — do not read booleans from `$attributes->has()`.

---

## 3. HTMX + progressive enhancement

HTMX loads from CDN in `themes/default/layout.blade.php`.

### Golden rule
**Every HTMX control must also work without JavaScript.**

| Bad | Good |
|-----|------|
| `<button type="button" hx-get="...">` only | `<a href="..." hx-get="..." hx-target="#shop-catalog">` |
| Form with no `action` | Form with `action` + method POST |

### Shop catalog pattern (filters, search, sort)

```blade
<a href="{{ $url }}"
   class="filter-link"
   data-filter-category="{{ $slug }}"
   hx-get="{{ $url }}"
   hx-target="#shop-catalog"
   hx-swap="outerHTML"
   hx-push-url="true"
   hx-indicator="#catalog-loading">
    Category name
</a>
```

- **`href`** — full page navigation if HTMX fails
- **`hx-get`** — same URL, returns HTML partial when JS works
- **`hx-target="#shop-catalog"`** — only the product grid is replaced
- Controller checks `$request->header('HX-Request')` and returns `shop.partials.catalog-body` — see `Store/ProductController.php`

After partial swap, `shop/index.blade.php` runs `syncShopFilterHighlights()` and `syncShopCatalogMeta()` so sidebar active states and the page title match the URL.

**Category clicks** also update the title immediately via `data-filter-category-label` on filter links (before HTMX returns).

### Price filter (June 2026)

- Markup: `shop/partials/filters-panel.blade.php` — `[data-price-range-root]`, custom handles on `[data-price-rail]`
- JS: `resources/js/price-range-filter.js` (loaded from `resources/js/app.js`)
- Applies `min_price` / `max_price` on handle release via HTMX form submit
- **Progressive enhancement:** without JS, use URL query params or server-side links with price params

### Header search visibility

- Header search forms are wrapped in `@unless(request()->routeIs('products.index'))` in `components/shop/header.blade.php`
- Catalog page uses only the **catalog search hero** on `shop/index.blade.php`

### In stock filter (`game` branch)

The “In stock only” control is a `<button data-filter-stock-toggle>` outside the price form (not an `<a>` inside the form).

- Click handler in `shop/index.blade.php` calls `htmx.ajax()` with `push: true`.
- Server sets `data-in-stock="0|1"` on `#shop-catalog` in `shop/partials/catalog-body.blade.php`.
- `syncShopFilterHighlights()` reads that dataset to update checkbox UI and hidden form fields.

Do **not** rely on mutating `hx-get` after load — HTMX caches the original URL.

---

## 4. Forms & CSRF

Every POST form needs:

```blade
<form action="{{ route('cart.store') }}" method="POST">
    @csrf
    ...
</form>
```

Layout includes `<meta name="csrf-token" content="...">` for HTMX — see `htmx:configRequest` in layout.

**419 Page Expired** = CSRF token mismatch. Hard-refresh the page or check session cookies.

---

## 5. CSS conventions

- Utility classes via Tailwind in Blade
- Shared shop styles in `resources/css/app.css` under `@layer components`
- Brand colors use CSS variables: `var(--shop-primary)`, `var(--color-primary)`
- After editing CSS: `npm run build`

Filter link classes: `.filter-link`, `.filter-link-active`, `.filter-link-nested`, `.filter-pill`, `.filter-pill-active`

Price filter: `.price-filter`, `.price-filter-rail`, `.price-filter-handle`, `.price-filter-fill`

Header category row: `.header-cat-nav` — hidden on `home` and `products.index` routes (duplicate nav removed).

Homepage mobile grids: `.product-grid-home` — 2-column compact cards under 640px.

---

## 6. Layout chain

```
home.blade.php
  → @extends('store.layout')
    → @extends('themes.default.layout')
      → header, main, footer, @stack('scripts')
```

Use `@push('scripts')` / `@push('head')` in child views; layout must have `@stack('scripts')` (it does).

---

## 7. Where shop pages live

| Page | View | Controller |
|------|------|------------|
| Homepage | `home.blade.php` | `HomeController` |
| Product list | `shop/index.blade.php` | `Store/ProductController@index` |
| Product detail | `shop/show.blade.php` | `Store/ProductController@show` |
| Cart | `store/cart/index.blade.php` | `Store/CartController` |
| Checkout | `checkout/*.blade.php` | `CheckoutController` |

---

## 8. Admin (Filament)

Separate from storefront views. Lives under `app/Filament/`. Do not mix Filament PHP with Blade storefront templates.

Access: **`/parrot`** with staff account (`is_admin` or Shield roles). **`/admin`** is not used and returns 404.

If a **customer** is logged into the shop and visits `/parrot`, they are logged out and sent to the staff login page (`EnsureFilamentPanelAccess`).

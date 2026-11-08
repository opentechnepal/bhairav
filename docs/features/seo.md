# SEO

## Storefront pages

Indexed: home, product index, product detail. **Noindex**: cart, checkout, orders.

Meta tags are rendered via `components/seo.blade.php` from `SeoData` built by `SeoHelper`.

## Admin fields

- **Products**: `meta_title` (70 chars), `meta_description` (160 chars) in Filament SEO section.
- **Shops**: optional `meta_description` for home page fallback.

## Sitemap & robots

- `GET /sitemap.xml` — home, `/products`, category filters, active product URLs.
- `GET /robots.txt` — disallows admin, cart, checkout, orders, profile, auth; sitemap URL from `APP_URL`.

## Structured data

- Home: `Organization` + `WebSite` JSON-LD (`Organization.sameAs` when social URLs are set in store settings)
- Product: `Product`, `Offer`, `BreadcrumbList`

Admin panel and Breeze auth pages are not optimized for SEO.

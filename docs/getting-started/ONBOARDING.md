# Onboarding guide (for new developers)

**Start here** if you are new to this project or new to programming. This guide explains *what* Nepal Shop is, *how the pieces fit together*, and *how to run everything on your machine*.

Last updated: 2026-06-05

---

## 1. What is Nepal Shop?

Nepal Shop is an **online store platform** for Nepal (prices in NPR, districts/provinces, eSewa/Khalti payments). It has **three main parts**:

| Part | Technology | Who uses it |
|------|------------|-------------|
| **Web storefront** | Laravel + Blade + HTMX + Tailwind | Customers in a browser |
| **Admin panel** | Filament (inside Laravel) | Shop owner / staff |
| **Mobile app** | Flutter (Android) | Customers on phones |

All three talk to the **same Laravel backend** and **same MySQL database**.

**Live production site:** [https://ingcokathmandu.com](https://ingcokathmandu.com)  
**API base URL:** `https://ingcokathmandu.com/api/v1`

---

## 2. Folder layout (where code lives)

```
Nepal_shop_project/
├── nepal-shop/              ← Laravel web + API + admin (THIS IS THE BACKEND)
│   ├── app/                 ← PHP business logic (Controllers, Models, Services)
│   ├── routes/web.php       ← Browser URLs (/, /products, /cart, …)
│   ├── routes/api.php       ← Mobile API URLs (/api/v1/…)
│   ├── resources/views/     ← HTML templates (Blade)
│   ├── resources/css/       ← Tailwind styles
│   ├── database/            ← Migrations + seeders (DB structure + demo data)
│   ├── docs/                ← You are reading this
│   └── tests/               ← Automated checks (PHPUnit)
│
└── nepal_shop_app/
    └── nepal_shop_app/      ← Flutter Android app
        ├── lib/               ← Dart source code
        ├── docs/overview.md   ← App-specific notes
        └── env.local.json     ← API URL for local dev
```

**Rule of thumb:** If you change how the **website** looks or how **checkout** works on the web, edit `nepal-shop/`. If you change the **Android app**, edit `nepal_shop_app/nepal_shop_app/`.

---

## 3. Big picture — how a “Add to cart” click works

```mermaid
sequenceDiagram
    participant Browser as Browser (web)
    participant Laravel as Laravel
    participant DB as MySQL

    Browser->>Laravel: POST /cart (product_id, quantity)
    Laravel->>DB: Save cart row (session or user)
    Laravel->>Browser: Redirect to /cart with success message
```

**Mobile app** does the same thing via JSON:

```mermaid
sequenceDiagram
    participant App as Flutter app
    participant API as Laravel API
    participant DB as MySQL

    App->>API: POST /api/v1/cart/items (JSON + Bearer token or X-Device-Id)
    API->>DB: Save cart row
    API->>App: JSON response with updated cart
```

You do **not** need to understand every line on day one. Remember: **Browser or App → Laravel → Database**.

---

## 4. Web stack — concepts in plain English

### Laravel
A PHP **framework**. It receives HTTP requests, runs your code, returns HTML or JSON.

Important folders:
- `routes/web.php` — maps URLs to controller methods
- `app/Http/Controllers/` — handles each page/action
- `app/Models/` — one class per database table (Product, Order, …)
- `app/Services/` — shared business logic (CartService, OrderService, …)

### Blade
HTML templates with `{{ variables }}` and `@if` / `@foreach`. Files end in `.blade.php` under `resources/views/`.

Example: product cards live in `resources/views/components/product-card.blade.php`.

### HTMX
A small JavaScript library that lets the server return **HTML fragments** instead of full pages. Used on the shop catalog (filters, search) so the product grid updates without a full reload.

**Important pattern:** Always provide a normal `href` link first, then add HTMX on top. See [COMPONENT-GUIDE.md](COMPONENT-GUIDE.md).

### Tailwind CSS
Utility CSS classes in HTML (`flex`, `rounded-xl`, `text-sm`). Source: `resources/css/app.css`. After CSS changes run `npm run build`.

### Filament admin
Pre-built admin UI at `/parrot`. Shop settings, products, orders, coupons — managed here.

---

## 5. Flutter stack — concepts in plain English

### Flutter
Google’s UI toolkit. You write **Dart** code; Flutter draws buttons, lists, screens.

### This app’s structure
| Folder | Purpose |
|--------|---------|
| `lib/core/` | API client (Dio), auth tokens, config |
| `lib/features/auth/` | Login, register, Google, OTP |
| `lib/features/catalog/` | Product list & detail |
| `lib/features/cart/` | Cart screen |
| `lib/features/checkout/` | Address + payment |
| `lib/router/` | Navigation (which screen shows when) |

### Riverpod
State management — “providers” hold data (cart count, user session) and rebuild widgets when data changes.

### How the app finds the API
`env.local.json` (local) or `env.production.json` (release) sets the base URL, e.g. `http://10.0.2.2:8001/api/v1` for Android emulator → host machine.

---

## 6. First-time setup (web backend)

### Prerequisites
Install: PHP 8.3+, Composer, Node.js, MySQL/MariaDB.

```bash
cd ~/Projects/Nepal_shop_project/nepal-shop
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` — see comments in `.env.example`. Minimum for local:

```env
APP_URL=http://127.0.0.1:8001
DB_CONNECTION=mysql
DB_DATABASE=laravel_ecom
DB_USERNAME=root
DB_PASSWORD=your_password
SESSION_SECURE_COOKIE=false
SHOP_DEFAULT_SLUG=default
```

```bash
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve --port=8001
```

Open in browser:
- Storefront: http://127.0.0.1:8001
- Admin: http://127.0.0.1:8001/parrot

### Demo logins (change in production!)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@nepalshop.test | password |
| Customer | customer@nepalshop.test | password |

---

## 7. First-time setup (Flutter app)

```bash
cd ~/Projects/Nepal_shop_project/nepal_shop_app/nepal_shop_app
flutter pub get
flutter run --dart-define-from-file=env.local.json
```

**Requirements:** Laravel must be running on port **8001** (or update `env.local.json` to match).

More detail: `nepal_shop_app/nepal_shop_app/docs/overview.md`

---

## 8. Running tests

Tests use an in-memory SQLite database — you do **not** need MySQL running for tests.

```bash
cd nepal-shop
export PHP_INI_SCAN_DIR="/etc/php/conf.d:$(pwd)/.php-conf"
./vendor/bin/phpunit
```

If `./vendor/bin/phpunit` is not found, run `composer install` first.

Read a failing test name → open the matching file in `tests/` → that tells you what broke.

---

## 9. Common workflows

### “I changed a Blade view”
Refresh the browser. If styles look wrong: `npm run build`.

### “I changed PHP (controller/model)”
Refresh the browser. No restart needed unless you changed config.

### “I changed routes”
Run `php artisan route:clear` locally. On production also `php artisan route:cache`.

### “I changed the database”
Create a migration: `php artisan make:migration describe_what_you_did`  
Then: `php artisan migrate`

### “I changed Flutter UI”
Save the file — hot reload in the terminal (`r`) or hot restart (`R`).

---

## 10. Glossary

| Term | Meaning |
|------|---------|
| **Route** | URL path mapped to code, e.g. `/cart` → `CartController@store` |
| **Controller** | Class method that handles one request |
| **Model** | PHP class representing a DB table |
| **Migration** | Version-controlled DB schema change |
| **Seeder** | Script that inserts demo data |
| **Middleware** | Code that runs *before* the controller (auth, shop context) |
| **Sanctum** | Laravel API tokens for mobile login |
| **CSRF** | Security token on web forms — prevents forged POST requests |
| **HTMX** | JS that swaps HTML partials without full page reload |
| **Widget** | Flutter UI building block |
| **Provider** | Riverpod object that supplies data to widgets |

---

## 11. What to read next

| Document | When |
|----------|------|
| [FIRST-TASKS.md](FIRST-TASKS.md) | Your first week — small tasks in order |
| [COMPONENT-GUIDE.md](COMPONENT-GUIDE.md) | Blade components, buttons, HTMX patterns |
| [KNOWN-ISSUES.md](KNOWN-ISSUES.md) | Open bugs — don’t rediscover them |
| [architecture/architecture.md](../architecture/architecture.md) | Deeper system design |
| [api/api.md](../api/api.md) | REST API for mobile |
| [deployment/deployment-cpanel.md](../deployment/deployment-cpanel.md) | Uploading to production |
| Flutter `docs/overview.md` | Mobile-specific architecture |

---

## 12. Getting unstuck

1. **Read the error message** — Laravel shows helpful errors when `APP_DEBUG=true`.
2. **Check `storage/logs/laravel.log`** — server-side errors land here.
3. **Browser DevTools → Network tab** — see if a request returned 419 (CSRF), 422 (validation), 500 (server error).
4. **Search the codebase** for the URL or button text you see on screen.
5. **Ask with context:** what you clicked, what you expected, screenshot or error text.

Welcome aboard — start with [FIRST-TASKS.md](FIRST-TASKS.md).

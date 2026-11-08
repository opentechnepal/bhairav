# First tasks (learning path)

Ordered tasks for a new developer. Each builds skills you need for this project. **Do them in order** unless your mentor says otherwise.

Estimated time: 1–2 weeks part-time.

---

## Week 0 — Environment

- [ ] Complete [ONBOARDING.md](ONBOARDING.md) setup (web + optional Flutter)
- [ ] Log in to storefront as `customer@nepalshop.test`
- [ ] Log in to admin at `/parrot` as `admin@nepalshop.test`
- [ ] Run `./vendor/bin/phpunit` once — note pass/fail count

**Learn:** You can run the full stack locally.

---

## Task 1 — Trace a page (read only)

**Goal:** Understand request → response.

1. Open http://127.0.0.1:8001/products
2. Find the route in `routes/web.php` (`products.index`)
3. Open `app/Http/Controllers/Store/ProductController.php` → `index()`
4. Open `resources/views/shop/index.blade.php`

**Deliverable:** Write 3 sentences in your notes: URL → controller → view file.

---

## Task 2 — Change copy on homepage

**Goal:** Edit Blade safely.

1. Open `resources/views/home.blade.php`
2. Change the hero subline or “Why us” heading
3. Refresh browser — confirm change

**Do not** change PHP logic yet.

---

## Task 3 — Fix checkout address pre-fill (real bug)

**Goal:** JS + forms + reading existing code.

**Problem:** On checkout address step, district dropdown stays empty until user picks province manually, even when they have a saved default address.

**Files to read:**
- `resources/views/checkout/address.blade.php`
- `app/Http/Controllers/CheckoutController.php` (or similar)
- Account address form for reference

**Hint:** On page load, if province is already selected, trigger the same JS that loads districts.

**Deliverable:** PR or branch; test with customer account that has a saved address.

---

## Task 4 — Shop filters (done — verify)

**Goal:** HTMX + progressive enhancement.

Filters were fixed to use `<a href>` + HTMX. **Your job:** verify and learn.

1. Open `/products`
2. Click **Groceries** — products should filter
3. Disable JavaScript in DevTools → click category again — should still work (full page load)
4. Confirm sidebar highlight matches selected category

**Files:** `shop/partials/filters-panel.blade.php`, `shop/index.blade.php`, `resources/css/app.css`

---

## Task 5 — Add to cart end-to-end

**Goal:** Form POST + session cart.

1. Homepage → Add to cart → should land on `/cart` with item
2. If broken, read `components/product-add-to-cart.blade.php` and `Store/CartController.php`
3. Read [COMPONENT-GUIDE.md](COMPONENT-GUIDE.md) section on `x-button`

**Deliverable:** Screenshot of cart with item; note any remaining bugs in [KNOWN-ISSUES.md](KNOWN-ISSUES.md).

---

## Task 6 — Read one API endpoint

**Goal:** Connect web to mobile.

1. Open [api/api.md](../api/api.md)
2. Run: `curl -s http://127.0.0.1:8001/api/v1/products | head`
3. Find the matching controller in `app/Http/Controllers/Api/V1/`
4. Open Flutter `lib/features/catalog/` — find where products are fetched

**Deliverable:** Diagram on paper: Flutter screen → API route → Controller → Model.

---

## Task 7 — Write one test

**Goal:** PHPUnit basics.

1. Open `tests/Feature/CartTest.php` (or similar)
2. Copy an existing test method
3. Add a test: “guest can add product without variants to cart”
4. Run `./vendor/bin/phpunit --filter=YourTestName`

---

## Task 8 — Deploy doc walkthrough (read only)

**Goal:** Know how production works.

1. Read [deployment/deployment-cpanel.md](../deployment/deployment-cpanel.md)
2. Read [deployment/production-checklist.md](../deployment/production-checklist.md)
3. List 5 commands run after every deploy

**Do not** deploy to production until a senior approves.

---

## Task 9 — Flutter (optional)

If you work on mobile:

1. Run app with `env.local.json`
2. Login as customer
3. Add item to cart in app while Laravel runs locally
4. Read `lib/core/` — how `Dio` sends `Authorization` header

---

## When stuck

1. [KNOWN-ISSUES.md](KNOWN-ISSUES.md)
2. `storage/logs/laravel.log`
3. Browser Network tab
4. Ask with: steps to reproduce + screenshot + log snippet

---

## After these tasks

You should be able to:
- Find any storefront page in routes → controller → view
- Edit Blade and CSS safely
- Understand HTMX partial updates
- Trace API calls to Flutter
- Run tests and read failures

Next: pick an item from [KNOWN-ISSUES.md](KNOWN-ISSUES.md) or ask for a small feature ticket.

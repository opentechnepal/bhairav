# Client content — outstanding (TODO(client))

Everything below is a placeholder in the repo, deliberately waiting on Bhairav.
Search `TODO(client)` for the exact lines.

## Brand assets

- [x] Interim warm Nepal pet-store paw badge (`public/images/bhairav-mark.svg`) and transparent lockup (`public/images/bhairav-logo.svg`) shipped — swap 1:1 if the client supplies a different final logo.
- [ ] Upload the client's final logo and favicon in Filament → Shop settings (overrides the SVG fallbacks).
- [ ] Confirm whether the client prefers this warmer/playful pastel aesthetic (`opentechnepal/bhairav`) or a darker/bolder corporate palette.

## Contact and location

- [ ] Confirm the Banepa shop address (used in footer, contact and legal copy).
- [ ] Confirm the public phone number and WhatsApp number (editable live in **Admin `/admin` → Shops → Shipping & Contact → `WhatsApp contact number`**, powers the bottom-right floating WhatsApp button).
- [ ] Confirm opening hours (currently `Sun–Fri 10:00–18:00 NPT`).
- [ ] Confirm official Facebook and Instagram URLs.
- [ ] Confirm support email (currently `care@bhairavpet.com.np`).

Sources: `database/seeders/DatabaseSeeder.php`, `components/shop/footer.blade.php`,
`components/shop/deals-ticker.blade.php`, announcement bar in `themes/default/layout.blade.php`.

## Photography

- [ ] Real pet / product photography (warm light, consistent 4:3).
- [ ] Product gallery images to replace generated placeholders in `storage/app/public/products/*.svg`.
- [ ] Home hero image (`shops/heroes/fallback.jpg`) and hero slide images.
- [ ] Category images, popup-ad image, and open-graph share image.

## Copy

- [ ] Review privacy policy and terms of service (`database/seeders/LegalPagesSeeder.php`).
- [ ] Per-product feeding guidance (the generic copy lives in `shop/show.blade.php`).
- [ ] Care service descriptions and enquiry wording (`components/shop/home-services.blade.php`).
- [ ] Delivery lead times and charges (Kathmandu Valley vs rest of Nepal).

## Operations

- [ ] Change seeded demo passwords (`admin@bhairav.test`, `customer@bhairav.test`, `marketing@bhairav.test`).
- [ ] Replace `esewa_enabled` / `khalti_enabled` demo credentials with production keys.
- [ ] Point the production domain at the app and update `APP_URL`.

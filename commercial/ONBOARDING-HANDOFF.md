# Client onboarding & handoff checklist

Use after contract signed. Tick each item before marking project complete.

## 1. Access & infrastructure

- [ ] Production server provisioned (cPanel / VPS / Docker)
- [ ] Domain DNS → server IP
- [ ] SSL certificate active (HTTPS)
- [ ] MySQL database created
- [ ] `.env` configured (see [../docs/deployment/production-checklist.md](../docs/deployment/production-checklist.md))
- [ ] `php artisan migrate --seed` or production seed strategy agreed
- [ ] `php artisan storage:link`
- [ ] Redis enabled (recommended): `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`

## 2. Branding (Filament → Shop settings)

- [ ] Shop name, tagline, footer text
- [ ] Logo + favicon uploaded
- [ ] Primary / accent colors
- [ ] Theme key: `default` | `modern` | `minimal`
- [ ] Store mode: full store vs catalog-only
- [ ] Hero slides (if used)
- [ ] Custom domain field set (super admin)

## 3. Catalog

- [ ] Categories created
- [ ] Products imported (CSV or manual)
- [ ] Shipping zones (provinces/districts/rates)
- [ ] Coupons (if any)
- [ ] Test product with variant + images

## 4. Payments

- [ ] eSewa credentials + test transaction
- [ ] Khalti credentials + test transaction
- [ ] COD enabled/disabled per client wish
- [ ] Manual QR/bank instructions (if used)
- [ ] Webhook URLs registered with gateways:
  - `https://[domain]/payments/esewa/webhook`
  - `https://[domain]/payments/khalti/webhook`

## 5. Staff accounts

- [ ] Super admin / merchant accounts created
- [ ] Marketing role (if needed)
- [ ] Shield permissions regenerated after upgrade:
  ```bash
  php artisan shield:generate --all --panel=admin --no-interaction
  ```

## 6. Smoke tests (production)

- [ ] `GET /health` → OK
- [ ] Homepage loads with branding
- [ ] `GET /products` — search, category filter, **price slider**
- [ ] Add to cart → checkout → place order (test payment)
- [ ] Admin: order appears, status update sends email
- [ ] `GET /api/v1/shop` returns branding JSON

## 7. Mobile app (Pro tier)

- [ ] `env.[client].production.json` with `API_BASE_URL`
- [ ] Firebase `google-services.json` in Flutter project
- [ ] Release APK built and tested against production API
- [ ] FCM device registration on login
- [ ] Payment WebView return URL tested

## 8. Handoff package to client

Deliver:

- [ ] Admin URL + staff credentials (secure channel)
- [ ] Link to [../docs/admin/admin-guide.md](../docs/admin/admin-guide.md)
- [ ] This checklist (completed)
- [ ] Support contact & warranty end date
- [ ] Backup procedure (if managed hosting)

## 9. Post-launch (optional retainer)

- [ ] Monitoring for `/health`
- [ ] Update procedure documented
- [ ] Monthly backup verification

---

**Support docs:** [../docs/README.md](../docs/README.md) · **Sales:** [README.md](README.md)

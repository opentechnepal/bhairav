# Firebase service account (FCM)

This file is **not** in git. Place your downloaded JSON here as `firebase-credentials.json`.

## 3 steps (Firebase Console)

1. Open [Firebase Console](https://console.firebase.google.com/) → project **nepalshop-first** → **Project settings** (gear) → **Service accounts**.
2. Click **Generate new private key** → confirm → save the downloaded JSON as:
   ```
   storage/app/firebase-credentials.json
   ```
   (path is relative to the Laravel project root: `/home/spiral/Projects/nepal-shop/storage/app/firebase-credentials.json`)

3. Ensure `.env` contains (already set locally if you followed setup):
   ```
   FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json
   FIREBASE_PROJECT_ID=nepalshop-first
   ```

## Verify locally

```bash
php artisan tinker --execute="echo app(\App\Services\PushNotificationService::class)->isConfigured() ? 'yes' : 'no';"
```

Expect `yes` when the JSON file exists and `kreait/firebase-php` is installed.

Optional push test (needs a user with a registered device via `POST /api/v1/devices`):

```bash
php artisan firebase:test-push customer@nepalshop.test
```

See also `docs/deployment/deployment.md` (Firebase / FCM section).

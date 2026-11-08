# Security Policy

## Reporting vulnerabilities

If you discover a security issue, please email the maintainers privately rather than opening a public issue. Include steps to reproduce and affected versions.

## Production checklist

- Set `APP_ENV=production`, `APP_DEBUG=false`, and serve only over HTTPS.
- Configure `ESEWA_SECRET_KEY` and `KHALTI_WEBHOOK_SECRET`; keep `PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS=false`.
- Set `SANCTUM_TOKEN_EXPIRATION` to a reasonable lifetime (default 30 days).
- Configure `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` for OAuth; restrict OAuth redirect URIs in Google Cloud Console.
- Run `php artisan config:cache` and `php artisan route:cache` after deployment.
- Use queue workers for async jobs; restrict `/parrot` and webhook URLs at the edge if possible.

See [docs/security/security.md](docs/security/security.md) for audit notes, headers, and webhook verification details.

#!/usr/bin/env bash
# Build a production-ready zip for manual upload to cPanel (File Manager).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAGING="${ROOT}/build/cpanel-staging"
DIST="${ROOT}/dist"
ARCHIVE_BASENAME="nepalshop-cpanel-$(date +%Y%m%d-%H%M)"

cd "$ROOT"

echo "==> Installing PHP dependencies (production)..."
# Ignore ext-sodium locally if missing; enable ext-sodium on cPanel (required for Firebase JWT).
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
  --ignore-platform-req=ext-sodium \
  --ignore-platform-req=ext-iconv

echo "==> Building frontend assets..."
if [[ -f package-lock.json ]]; then
  npm ci
else
  npm install
fi
npm run build

echo "==> Clearing local caches (do not ship cached config)..."
php artisan config:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true
php artisan view:clear 2>/dev/null || true

echo "==> Staging files..."
rm -rf "$STAGING"
mkdir -p "$STAGING" "$DIST"

rsync -a \
  --exclude='.git/' \
  --exclude='.github/' \
  --exclude='.cursor/' \
  --exclude='.codex/' \
  --exclude='.idea/' \
  --exclude='.vscode/' \
  --exclude='.zed/' \
  --exclude='.phpunit.cache/' \
  --exclude='.phpunit.result.cache' \
  --exclude='.env' \
  --exclude='.env.backup' \
  --exclude='.env.production' \
  --exclude='node_modules/' \
  --exclude='tests/' \
  --exclude='/build/' \
  --exclude='/dist/' \
  --exclude='storage/logs/*.log' \
  --exclude='storage/framework/cache/data/*' \
  --exclude='storage/framework/sessions/*' \
  --exclude='storage/framework/views/*.php' \
  --exclude='storage/pail/' \
  --exclude='public/hot' \
  --exclude='public/storage' \
  --exclude='Homestead.json' \
  --exclude='Homestead.yaml' \
  --exclude='auth.json' \
  "$ROOT/" "$STAGING/"

# Ensure writable storage dirs exist in the zip
mkdir -p \
  "$STAGING/storage/app/public" \
  "$STAGING/storage/framework/cache/data" \
  "$STAGING/storage/framework/sessions" \
  "$STAGING/storage/framework/views" \
  "$STAGING/storage/logs" \
  "$STAGING/bootstrap/cache"

touch "$STAGING/storage/logs/.gitkeep"

echo "==> Linking public/storage -> storage/app/public..."
rm -rf "$STAGING/public/storage"
ln -sfn ../storage/app/public "$STAGING/public/storage"

echo "==> Creating archive..."
rm -f "$DIST"/nepalshop-cpanel-*.zip "$DIST"/nepalshop-cpanel-*.tar.gz

ARCHIVE_PATH=""
if command -v zip >/dev/null 2>&1; then
  ARCHIVE_PATH="$DIST/${ARCHIVE_BASENAME}.zip"
  (cd "$STAGING" && zip -rq "$ARCHIVE_PATH" . -x "*.DS_Store")
else
  echo "    (zip not found — using .tar.gz; cPanel can extract both)"
  ARCHIVE_PATH="$DIST/${ARCHIVE_BASENAME}.tar.gz"
  tar -czf "$ARCHIVE_PATH" -C "$STAGING" .
fi

BYTES=$(wc -c < "$ARCHIVE_PATH" | tr -d ' ')
MB=$(awk "BEGIN {printf \"%.1f\", $BYTES/1024/1024}")

echo ""
echo "Done: $ARCHIVE_PATH (${MB} MB)"
echo ""
echo "Next: see docs/deployment/deployment-cpanel.md for upload and .env setup on the server."

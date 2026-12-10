#!/bin/sh
set -e

cd /var/www/html

# Ensure writable dirs (important when volumes are mounted)
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

if [ "${WAIT_FOR_DB:-true}" = "true" ]; then
  /var/www/html/deploy/docker/wait-for-db.sh
fi

if [ "${WAIT_FOR_REDIS:-true}" = "true" ]; then
  /var/www/html/deploy/docker/wait-for-redis.sh
fi

if [ "${WAIT_FOR_REDIS:-true}" = "true" ]; then
  /var/www/html/deploy/docker/wait-for-redis.sh
fi

# Public disk symlink for product images
php artisan storage:link --force 2>/dev/null || true

if [ "${APP_ENV:-local}" != "production" ]; then
  echo "WARNING: APP_ENV=${APP_ENV:-local} — set APP_ENV=production in Coolify/Dokploy and redeploy."
fi

if [ "${QUEUE_CONNECTION:-redis}" = "sync" ]; then
  echo "WARNING: QUEUE_CONNECTION=sync blocks HTTP workers on queued jobs. Use redis (recommended) or database."
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  # Always run: on a brand-new database the migrations table does not exist yet,
  # so any "are there pending migrations?" probe fails and would silently skip
  # the very first migration. `migrate` is a no-op when nothing is pending.
  echo "Running migrations..."
  php artisan migrate --force --isolated
fi

if [ "${APP_ENV:-local}" = "production" ]; then
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
else
  php artisan config:clear
  php artisan route:clear
  php artisan view:clear
fi

# Queue worker: disabled when QUEUE_CONNECTION=sync (avoids wasted DB polling)
QUEUE_CONF="/etc/supervisor/conf.d/laravel-queue.conf"
QUEUE_CONN="${QUEUE_CONNECTION:-redis}"
if [ "$QUEUE_CONN" = "sync" ]; then
  cat > "$QUEUE_CONF" <<'EOF'
[program:laravel-queue]
command=/bin/true
autostart=false
autorestart=false
stdout_logfile=/dev/null
stderr_logfile=/dev/null
EOF
else
  cat > "$QUEUE_CONF" <<EOF
[program:laravel-queue]
command=php /var/www/html/artisan queue:work ${QUEUE_CONN} --sleep=3 --tries=3 --max-time=3600 --memory=128
directory=/var/www/html
user=www-data
autostart=true
autorestart=true
startretries=10
startsecs=3
stopwaitsecs=3600
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0
EOF
fi

exec "$@"

#!/bin/sh
# Wait until MySQL accepts connections (used on container start).
set -e

host="${DB_HOST:-mysql}"
port="${DB_PORT:-3306}"
user="${DB_USERNAME:-root}"
pass="${DB_PASSWORD:-}"
max=60
i=0

echo "Waiting for database at ${host}:${port}..."

while [ "$i" -lt "$max" ]; do
  if php -r "
    try {
      new PDO(
        'mysql:host=${host};port=${port}',
        '${user}',
        '${pass}',
        [PDO::ATTR_TIMEOUT => 2]
      );
      exit(0);
    } catch (Throwable \$e) {
      exit(1);
    }
  "; then
    echo "Database is ready."
    exit 0
  fi
  i=$((i + 1))
  sleep 2
done

echo "Database not ready after ${max} attempts."
exit 1

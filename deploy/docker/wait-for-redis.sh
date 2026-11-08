#!/bin/sh
# Wait until Redis accepts connections (used on container start).
set -e

host="${REDIS_HOST:-redis}"
port="${REDIS_PORT:-6379}"
max=30
i=0

echo "Waiting for Redis at ${host}:${port}..."

while [ "$i" -lt "$max" ]; do
  if php -r "
    \$socket = @fsockopen('${host}', (int) '${port}', \$errno, \$errstr, 2);
    if (\$socket) {
      fclose(\$socket);
      exit(0);
    }
    exit(1);
  "; then
    echo "Redis is ready."
    exit 0
  fi
  i=$((i + 1))
  sleep 1
done

echo "Redis not ready after ${max} attempts."
exit 1

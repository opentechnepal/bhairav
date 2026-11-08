#!/bin/sh
# Smoke test key routes after deploy. Usage: ./deploy/docker/smoke-test.sh [base_url]
set -e

BASE="${1:-http://127.0.0.1}"
FAIL=0

check() {
  path="$1"
  expect="${2:-200}"
  url="${BASE}${path}"
  code=$(curl -sS -o /tmp/smoke_body.txt -w "%{http_code}" --max-time 20 "$url" || echo "000")
  if [ "$code" = "$expect" ]; then
    echo "OK  ${path} → HTTP ${code}"
  else
    echo "FAIL ${path} → HTTP ${code} (expected ${expect})"
    head -c 120 /tmp/smoke_body.txt 2>/dev/null || true
    echo
    FAIL=1
  fi
}

echo "Smoke test: ${BASE}"
check "/up"
check "/health"
check "/"
check "/api/v1/shop"

exit "$FAIL"

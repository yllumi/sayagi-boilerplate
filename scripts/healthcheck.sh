#!/usr/bin/env bash
#
# Readiness probe for cron/uptime monitors.
#
# Usage:
#   scripts/healthcheck.sh                        # APP_URL or localhost
#   scripts/healthcheck.sh https://example.com
#
# Exit 0 = ready, 1 = degraded/unreachable. Prints the JSON body either way.
set -euo pipefail

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  . ./.env
  set +a
fi

BASE_URL="${1:-${APP_URL:-http://127.0.0.1:8989}}"
URL="${BASE_URL%/}/health/ready"
BODY="$(mktemp)"

trap 'rm -f "$BODY"' EXIT

STATUS="$(curl -sS --max-time 5 -o "$BODY" -w '%{http_code}' "$URL" || echo '000')"
echo "GET $URL -> HTTP $STATUS"
cat "$BODY" 2>/dev/null || true
echo

if [ "$STATUS" != "200" ]; then
  echo "READINESS FAILED" >&2
  exit 1
fi

echo "READY"

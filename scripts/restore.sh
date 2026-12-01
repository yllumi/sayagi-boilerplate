#!/usr/bin/env bash
#
# Restore a gzipped mysqldump produced by scripts/backup.sh.
#
# Usage:
#   scripts/restore.sh backups/db-20261201-120000.sql.gz
#   FORCE=1 scripts/restore.sh backups/db-20261201-120000.sql.gz
#
# DANGER: this overwrites the target database. Verify the backup first with
# scripts/verify-backup.sh and take a fresh backup before restoring.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

FILE="${1:-}"

if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
  echo "Usage: scripts/restore.sh backups/db-YYYYmmdd-HHMMSS.sql.gz" >&2
  exit 1
fi

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  . ./.env
  set +a
fi

: "${DB_HOST:?DB_HOST belum diset}"
: "${DB_PORT:=3306}"
: "${DB_DATABASE:?DB_DATABASE belum diset}"
: "${DB_USERNAME:?DB_USERNAME belum diset}"
: "${DB_PASSWORD:=}"

if [ "${FORCE:-0}" != "1" ]; then
  echo "PERINGATAN: database '$DB_DATABASE' di $DB_HOST akan DITIMPA dari $FILE."
  read -r -p "Ketik nama database untuk melanjutkan: " CONFIRM

  if [ "$CONFIRM" != "$DB_DATABASE" ]; then
    echo "Dibatalkan."
    exit 1
  fi
fi

if [ -n "${BACKUP_DOCKER_SERVICE:-}" ]; then
  gunzip -c "$FILE" | docker compose exec -T "$BACKUP_DOCKER_SERVICE" sh -c \
    "MYSQL_PWD='$DB_PASSWORD' mysql -h 127.0.0.1 -u'$DB_USERNAME' '$DB_DATABASE'"
else
  gunzip -c "$FILE" | MYSQL_PWD="$DB_PASSWORD" mysql \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" "$DB_DATABASE"
fi

echo "Restore selesai. Jalankan smoke test:"
echo "  curl -fsS http://127.0.0.1:8989/health/ready"

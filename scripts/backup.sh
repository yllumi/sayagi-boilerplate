#!/usr/bin/env bash
#
# Database + upload backup with simple retention.
#
# Usage:
#   scripts/backup.sh                    # uses .env
#   BACKUP_DOCKER_SERVICE=mysql scripts/backup.sh   # run mysqldump inside compose
#
# Output: backups/db-YYYYmmdd-HHMMSS.sql.gz (+ uploads-*.tar.gz when present).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  . ./.env
  set +a
fi

: "${DB_HOST:?DB_HOST belum diset (lihat .env)}"
: "${DB_PORT:=3306}"
: "${DB_DATABASE:?DB_DATABASE belum diset}"
: "${DB_USERNAME:?DB_USERNAME belum diset}"
: "${DB_PASSWORD:=}"

BACKUP_DIR="${BACKUP_DIR:-$ROOT/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
DB_DUMP="$BACKUP_DIR/db-$TIMESTAMP.sql.gz"
FILES_ARCHIVE="$BACKUP_DIR/uploads-$TIMESTAMP.tar.gz"

mkdir -p "$BACKUP_DIR"

echo "==> Backup database $DB_DATABASE"

if [ -n "${BACKUP_DOCKER_SERVICE:-}" ]; then
  docker compose exec -T "$BACKUP_DOCKER_SERVICE" sh -c \
    "MYSQL_PWD='$DB_PASSWORD' mysqldump -h 127.0.0.1 -u'$DB_USERNAME' --single-transaction --routines --triggers '$DB_DATABASE'" \
    | gzip -9 > "$DB_DUMP"
else
  MYSQL_PWD="$DB_PASSWORD" mysqldump \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" \
    --single-transaction --routines --triggers --set-gtid-purged=OFF \
    "$DB_DATABASE" | gzip -9 > "$DB_DUMP"
fi

if [ ! -s "$DB_DUMP" ]; then
  echo "Backup database GAGAL: file kosong." >&2
  rm -f "$DB_DUMP"
  exit 1
fi

echo "    $DB_DUMP ($(du -h "$DB_DUMP" | cut -f1))"

if [ -d "$ROOT/public/uploads" ] && [ -n "$(ls -A "$ROOT/public/uploads" 2>/dev/null || true)" ]; then
  echo "==> Backup uploads"
  tar -czf "$FILES_ARCHIVE" -C "$ROOT" public/uploads
  echo "    $FILES_ARCHIVE ($(du -h "$FILES_ARCHIVE" | cut -f1))"
fi

find "$BACKUP_DIR" -name 'db-*.sql.gz' -mtime +"$RETENTION_DAYS" -delete
find "$BACKUP_DIR" -name 'uploads-*.tar.gz' -mtime +"$RETENTION_DAYS" -delete

echo "==> Selesai. Retensi: $RETENTION_DAYS hari."
echo "    Uji restore: scripts/verify-backup.sh $DB_DUMP"

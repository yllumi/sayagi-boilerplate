#!/usr/bin/env bash
#
# Restore drill: prove a backup is actually usable.
#
# Usage:
#   scripts/verify-backup.sh backups/db-YYYYmmdd-HHMMSS.sql.gz
#
# Restores into a throwaway database (<DB_DATABASE>_verify_<timestamp>),
# checks that the schema and migration table came back, then drops it.
# Run this weekly (and after every schema change) as part of the backup policy.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

FILE="${1:-}"

if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
  echo "Usage: scripts/verify-backup.sh backups/db-YYYYmmdd-HHMMSS.sql.gz" >&2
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

TMP_DB="${DB_DATABASE}_verify_$(date +%s)"
MIN_TABLES="${MIN_TABLES:-5}"

run_mysql() {
  if [ -n "${BACKUP_DOCKER_SERVICE:-}" ]; then
    docker compose exec -T "$BACKUP_DOCKER_SERVICE" sh -c "MYSQL_PWD='$DB_PASSWORD' mysql -h 127.0.0.1 -u'$DB_USERNAME' $*"
  else
    MYSQL_PWD="$DB_PASSWORD" mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" "$@"
  fi
}

cleanup() {
  echo "==> Menghapus database uji $TMP_DB"
  run_mysql -e "DROP DATABASE IF EXISTS \`$TMP_DB\`;" || true
}
trap cleanup EXIT

echo "==> Membuat database uji $TMP_DB"
run_mysql -e "CREATE DATABASE \`$TMP_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

echo "==> Restore $FILE"
if [ -n "${BACKUP_DOCKER_SERVICE:-}" ]; then
  gunzip -c "$FILE" | docker compose exec -T "$BACKUP_DOCKER_SERVICE" sh -c \
    "MYSQL_PWD='$DB_PASSWORD' mysql -h 127.0.0.1 -u'$DB_USERNAME' '$TMP_DB'"
else
  gunzip -c "$FILE" | MYSQL_PWD="$DB_PASSWORD" mysql \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" "$TMP_DB"
fi

TABLES="$(run_mysql -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$TMP_DB';")"
echo "    Tabel terpulihkan: $TABLES"

if [ "$TABLES" -lt "$MIN_TABLES" ]; then
  echo "VERIFIKASI GAGAL: hanya $TABLES tabel (< $MIN_TABLES)." >&2
  exit 1
fi

MIGRATIONS="$(run_mysql -N -B -e "SELECT COUNT(*) FROM \`$TMP_DB\`.ph_migrations;" 2>/dev/null || echo 0)"
echo "    Baris ph_migrations: $MIGRATIONS"

if [ "$MIGRATIONS" -lt 1 ]; then
  echo "VERIFIKASI GAGAL: ph_migrations kosong." >&2
  exit 1
fi

echo "==> VERIFIKASI OK: backup dapat direstore."
echo "    Catat hasil ini di runbook backup (tanggal, file, jumlah tabel)."

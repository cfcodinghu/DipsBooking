#!/usr/bin/env bash
# SPDX-License-Identifier: AGPL-3.0-only
#
# DipsBooking restore: load a scripts/backup.sh archive into an EMPTY database
# and an empty public/uploads directory.
#
# Usage:
#   scripts/restore.sh BACKUP.tar.gz [--wipe] [--yes] [--allow-production] [--env-file FILE]
#
#   --wipe              Target not empty: drop every table in DB_DATABASE and move the
#                       current uploads to storage/restore-trash/<time>/ first.
#                       Without it the restore refuses a non-empty target.
#   --yes               Skip the typed confirmation (not honoured when APP_ENV=production).
#   --allow-production  Required when APP_ENV=production. Even then the database
#                       name must be typed; there is no unattended production restore.
#   --env-file FILE     .env to read DB_* and APP_ENV from (default: <project>/.env)
#
# The archive holds no .env and no storage/keys/: restore those from their own,
# separate backup (docs/RUNBOOK.md). Stop the cron job while restoring.
#
# Docker dev stack:  docker compose exec app bash scripts/restore.sh storage/backups/<file>.tar.gz --wipe
# Requires: php (CLI), mysql client, tar, gzip, sha256sum.

set -euo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$ROOT/.env"
ARCHIVE=""
WIPE=0
YES=0
ALLOW_PRODUCTION=0

die() { echo "restore: $*" >&2; exit 1; }

while [ $# -gt 0 ]; do
    case "$1" in
        --wipe) WIPE=1; shift ;;
        --yes) YES=1; shift ;;
        --allow-production) ALLOW_PRODUCTION=1; shift ;;
        --env-file) ENV_FILE="${2:?--env-file needs a file}"; shift 2 ;;
        -h|--help) sed -n '2,22p' "$0"; exit 0 ;;
        -*) die "unknown option: $1" ;;
        *) [ -z "$ARCHIVE" ] || die "only one backup file"; ARCHIVE="$1"; shift ;;
    esac
done

[ -n "$ARCHIVE" ] || die "usage: scripts/restore.sh BACKUP.tar.gz [--wipe] [--yes] [--allow-production]"
[ -f "$ARCHIVE" ] || die "no such backup: $ARCHIVE"
[ -f "$ENV_FILE" ] || die "no env file: $ENV_FILE"
for tool in php mysql tar gzip sha256sum; do
    command -v "$tool" >/dev/null 2>&1 || die "missing tool: $tool"
done

read_env() {
    php -r '
        require $argv[1] . "/vendor/autoload.php";
        \App\Engine\EnvLoader::load($argv[2]);
        foreach (["DB_CONNECTION", "DB_HOST", "DB_PORT", "DB_DATABASE", "DB_USERNAME", "DB_PASSWORD", "APP_ENV"] as $k) {
            echo $k, "=", base64_encode((string) ($_ENV[$k] ?? "")), "\n";
        }
    ' "$ROOT" "$ENV_FILE"
}
while IFS= read -r line; do key="${line%%=*}"; value="${line#*=}"
    printf -v "$key" '%s' "$(printf '%s' "$value" | base64 -d)"
done < <(read_env)

[ "${DB_CONNECTION:-mysql}" = "mysql" ] || die "only DB_CONNECTION=mysql is supported"
[ -n "${DB_DATABASE:-}" ] || die "DB_DATABASE is empty in $ENV_FILE"

# ── Production guard ──
APP_ENV_LC="$(printf '%s' "${APP_ENV:-}" | tr '[:upper:]' '[:lower:]')"
IS_PRODUCTION=0
case "$APP_ENV_LC" in
    production|prod|live) IS_PRODUCTION=1 ;;
esac
if [ "$IS_PRODUCTION" -eq 1 ]; then
    [ "$ALLOW_PRODUCTION" -eq 1 ] || die "APP_ENV=$APP_ENV: refusing to restore. Pass --allow-production if this is really intended."
    YES=0
fi

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

cat > "$WORK/my.cnf" <<EOF
[client]
host=${DB_HOST:-127.0.0.1}
port=${DB_PORT:-3306}
user=${DB_USERNAME:-}
password="${DB_PASSWORD//\"/\\\"}"
EOF
sql() { mysql --defaults-extra-file="$WORK/my.cnf" -N -B "$DB_DATABASE" "$@"; }

# ── Unpack and verify ──
tar -C "$WORK" -xzf "$ARCHIVE"
SRC="$(find "$WORK" -mindepth 1 -maxdepth 1 -type d -name 'dipsbooking-*' | head -n1)"
[ -n "$SRC" ] && [ -f "$SRC/MANIFEST" ] || die "not a DipsBooking backup (no MANIFEST)"
grep -qx 'format=dipsbooking-backup-1' "$SRC/MANIFEST" || die "unknown backup format"
(cd "$SRC" && sed -n 's/^sha256 //p' MANIFEST | sha256sum -c --quiet -) || die "checksum mismatch: backup is damaged"

# ── Inspect the target ──
TABLES="$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")"
UPLOADS="$ROOT/public/uploads"
mkdir -p "$UPLOADS"
UPLOAD_ENTRIES="$(find "$UPLOADS" -mindepth 1 -maxdepth 1 ! -name '.htaccess' | wc -l | tr -d ' ')"

echo "restore: backup     $(basename "$ARCHIVE")"
sed -n 's/^\(created_at\|app_version\|db_version\|database\)=/restore:   \1 = /p' "$SRC/MANIFEST"
echo "restore: target     database '$DB_DATABASE' on ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306} (APP_ENV=${APP_ENV:-unset})"
echo "restore:            $TABLES table(s); $UPLOADS: $UPLOAD_ENTRIES entr(y/ies)"

if [ "$TABLES" -gt 0 ] || [ "$UPLOAD_ENTRIES" -gt 0 ]; then
    [ "$WIPE" -eq 1 ] || die "target is not empty. Restore into an empty database and uploads folder, or pass --wipe."
    echo "restore: --wipe: ALL $TABLES table(s) in '$DB_DATABASE' will be dropped; current uploads move to storage/restore-trash/."
fi

if [ "$YES" -ne 1 ]; then
    [ -t 0 ] || die "confirmation needed: run interactively (or --yes outside production)"
    printf "restore: type the database name (%s) to continue: " "$DB_DATABASE"
    read -r answer
    [ "$answer" = "$DB_DATABASE" ] || die "confirmation did not match, nothing changed"
fi

# ── Empty the target (only with --wipe) ──
if [ "$TABLES" -gt 0 ]; then
    {
        echo "SET FOREIGN_KEY_CHECKS = 0;"
        sql -e "SELECT CONCAT('DROP VIEW IF EXISTS \`', REPLACE(table_name, '\`', '\`\`'), '\`;')
                FROM information_schema.views WHERE table_schema = DATABASE()"
        sql -e "SELECT CONCAT('DROP TABLE IF EXISTS \`', REPLACE(table_name, '\`', '\`\`'), '\`;')
                FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        echo "SET FOREIGN_KEY_CHECKS = 1;"
    } > "$WORK/drop.sql"
    sql < "$WORK/drop.sql"
    echo "restore: dropped $TABLES table(s)"
fi
if [ "$UPLOAD_ENTRIES" -gt 0 ]; then
    TRASH="$ROOT/storage/restore-trash/$(date -u +%Y%m%d-%H%M%SZ)-uploads"
    mkdir -p "$TRASH"
    find "$UPLOADS" -mindepth 1 -maxdepth 1 ! -name '.htaccess' -exec mv -t "$TRASH" {} +
    echo "restore: previous uploads moved to $TRASH"
fi

# ── Load ──
echo "restore: loading database"
sql < "$SRC/database.sql"
echo "restore: unpacking uploads"
tar -C "$UPLOADS" --no-same-owner -xzf "$SRC/uploads.tar.gz"

echo "restore: done. db_version = $(sql -e "SELECT \`value\` FROM \`settings\` WHERE \`key\` = 'db_version'" 2>/dev/null || echo '?')"
echo "restore: next: check storage/keys/ and .env belong to this installation, fix uploads ownership for the web user, re-enable cron."

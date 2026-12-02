#!/usr/bin/env bash
# SPDX-License-Identifier: AGPL-3.0-only
#
# DipsBooking backup: database dump + public/uploads in one timestamped archive.
#
# The archive never contains .env, storage/keys/ (payload and OAuth keys) or any
# other file outside public/uploads. Those secrets are backed up separately
# (docs/RUNBOOK.md, "Mentés"): without storage/keys/agent-payload.key the sealed
# webhook secrets and agent reviews in the dump cannot be read.
#
# Usage:
#   scripts/backup.sh [--dest DIR] [--retention-days N] [--env-file FILE]
#
#   --dest DIR            Where archives go (default: storage/backups, outside the web root)
#   --retention-days N    Delete dipsbooking-*.tar.gz in DIR older than N days (default 14, 0 = keep all)
#   --env-file FILE       .env to read DB_* from (default: <project>/.env)
#
# Docker dev stack:  docker compose exec --user www-data app bash scripts/backup.sh
# Requires: php (CLI), mysqldump (MySQL or MariaDB client), tar, gzip, sha256sum.

set -euo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$ROOT/storage/backups"
RETENTION_DAYS=14
ENV_FILE="$ROOT/.env"

die() { echo "backup: $*" >&2; exit 1; }

while [ $# -gt 0 ]; do
    case "$1" in
        --dest) DEST="${2:?--dest needs a directory}"; shift 2 ;;
        --retention-days) RETENTION_DAYS="${2:?--retention-days needs a number}"; shift 2 ;;
        --env-file) ENV_FILE="${2:?--env-file needs a file}"; shift 2 ;;
        -h|--help) sed -n '2,20p' "$0"; exit 0 ;;
        *) die "unknown option: $1" ;;
    esac
done

[[ "$RETENTION_DAYS" =~ ^[0-9]+$ ]] || die "--retention-days must be a whole number"
[ -f "$ENV_FILE" ] || die "no env file: $ENV_FILE"
for tool in php mysql mysqldump tar gzip sha256sum; do
    command -v "$tool" >/dev/null 2>&1 || die "missing tool: $tool"
done

# Read DB_* exactly as the application does (App\Engine\EnvLoader), base64 so any
# character in the password survives the shell.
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

[ "${DB_CONNECTION:-mysql}" = "mysql" ] || die "only DB_CONNECTION=mysql is supported (demo SQLite is regenerated, not backed up)"
[ -n "${DB_DATABASE:-}" ] || die "DB_DATABASE is empty in $ENV_FILE"

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# Credentials go through a 0600 option file, never the command line (ps).
cat > "$WORK/my.cnf" <<EOF
[client]
host=${DB_HOST:-127.0.0.1}
port=${DB_PORT:-3306}
user=${DB_USERNAME:-}
password="${DB_PASSWORD//\"/\\\"}"
EOF

STAMP="$(date -u +%Y%m%d-%H%M%SZ)"
NAME="dipsbooking-$STAMP"
mkdir -p "$WORK/$NAME" "$DEST"

echo "backup: dumping database '$DB_DATABASE' from ${DB_HOST:-127.0.0.1}:${DB_PORT:-3306}"
mysqldump --defaults-extra-file="$WORK/my.cnf" \
    --single-transaction --quick --routines --triggers --no-tablespaces \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE" > "$WORK/$NAME/database.sql"

echo "backup: archiving public/uploads"
UPLOADS="$ROOT/public/uploads"
if [ -d "$UPLOADS" ]; then
    # .htaccess is part of the code (git), not user data; restore keeps the installed one.
    tar -C "$UPLOADS" --exclude='./.htaccess' -czf "$WORK/$NAME/uploads.tar.gz" .
else
    tar -czf "$WORK/$NAME/uploads.tar.gz" -T /dev/null
fi

DB_VERSION="$(mysql --defaults-extra-file="$WORK/my.cnf" -N -B "$DB_DATABASE" \
    -e "SELECT \`value\` FROM \`settings\` WHERE \`key\` = 'db_version'" 2>/dev/null || true)"
{
    echo "format=dipsbooking-backup-1"
    echo "created_at=$STAMP"
    echo "app_version=$(cat "$ROOT/VERSION" 2>/dev/null || echo unknown)"
    echo "db_version=${DB_VERSION:-unknown}"
    echo "database=$DB_DATABASE"
    (cd "$WORK/$NAME" && sha256sum database.sql uploads.tar.gz | sed 's/^/sha256 /')
} > "$WORK/$NAME/MANIFEST"

tar -C "$WORK" -czf "$DEST/$NAME.tar.gz.part" "$NAME"
mv "$DEST/$NAME.tar.gz.part" "$DEST/$NAME.tar.gz"
echo "backup: wrote $DEST/$NAME.tar.gz ($(du -h "$DEST/$NAME.tar.gz" | cut -f1))"

if [ "$RETENTION_DAYS" -gt 0 ]; then
    find "$DEST" -maxdepth 1 -type f -name 'dipsbooking-*.tar.gz' -mtime +"$RETENTION_DAYS" -print -delete \
        | sed 's/^/backup: removed (older than '"$RETENTION_DAYS"' days) /'
fi

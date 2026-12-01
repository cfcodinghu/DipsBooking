#!/usr/bin/env bash
# SPDX-License-Identifier: AGPL-3.0-only
#
# DipsBooking restore: load a scripts/backup.sh archive into an EMPTY database
# and an empty public/uploads directory.
#
# Usage:
#   scripts/restore.sh BACKUP.tar.gz [--wipe] [--yes] [--allow-production]
#                      [--no-safety-backup] [--env-file FILE]
#
#   --wipe               Allow a non-empty target: drop every table and view of DB_DATABASE
#                        (and nothing else) and move the current uploads to
#                        storage/restore-trash/<time>/. It does NOT skip the confirmation.
#   --yes                Confirm without typing (required when stdin is not a terminal).
#                        Ignored when the environment counts as production.
#   --allow-production   Required when APP_ENV is production, or is empty/unknown (fail closed).
#                        A production restore always asks for the database name to be typed.
#   --no-safety-backup   Skip the automatic scripts/backup.sh of the current, non-empty
#                        target (storage/backups/pre-restore/) taken before anything is dropped.
#   --env-file FILE      .env to read DB_* and APP_ENV from (default: <project>/.env)
#
# Every check (environment, options, archive, target) runs before the first
# destructive command. The archive holds no .env and no storage/keys/: restore
# those from their own backup (docs/RUNBOOK.md). Stop the cron job while restoring.
#
# Docker dev stack:  docker compose exec app bash scripts/restore.sh storage/backups/<file>.tar.gz --wipe --yes
# Requires: php (CLI), mysql client, tar (GNU), gzip, sha256sum, find.

set -euo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$ROOT/.env"
UPLOADS="$ROOT/public/uploads"
ARCHIVE=""
WIPE=0
YES=0
ALLOW_PRODUCTION=0
SAFETY_BACKUP=1

WORK=""
STAGE="checks"          # checks → safety-backup → dropping → uploads-moved → loading → uploads → done
SAFETY_FILE=""
TRASH=""
DB_DATABASE=""

say() { printf 'restore: %s\n' "$*"; }
die() { printf 'restore: ERROR: %s\n' "$*" >&2; exit 1; }

on_exit() {
    local code=$?
    [ -n "$WORK" ] && rm -rf -- "$WORK"
    [ "$code" -eq 0 ] && return 0
    case "$STAGE" in
        checks)        say "stopped before any change: the database and uploads are untouched." ;;
        safety-backup) say "the safety backup failed, so nothing was dropped: the database and uploads are untouched." ;;
        dropping)      say "FAILED while dropping tables: database '$DB_DATABASE' is PARTIALLY EMPTIED; uploads are untouched." ;;
        uploads-moved) say "FAILED while moving the old uploads: database '$DB_DATABASE' is EMPTY; uploads are partly in ${TRASH:-storage/restore-trash}." ;;
        loading)       say "FAILED while loading the dump: database '$DB_DATABASE' is PARTIALLY RESTORED and must not be used; public/uploads is empty." ;;
        uploads)       say "FAILED while placing the uploads: the database is restored, public/uploads is PARTIALLY restored." ;;
    esac
    if [ "$STAGE" != "checks" ] && [ "$STAGE" != "safety-backup" ]; then
        [ -n "$SAFETY_FILE" ] && say "the previous state is in $SAFETY_FILE (restore it with: scripts/restore.sh $SAFETY_FILE --wipe)"
        [ -n "$TRASH" ] && say "the previous uploads are in $TRASH"
    fi
    say "exit code $code"
}
trap on_exit EXIT

# ── 1. Options ──
while [ $# -gt 0 ]; do
    case "$1" in
        --wipe) WIPE=1; shift ;;
        --yes) YES=1; shift ;;
        --allow-production) ALLOW_PRODUCTION=1; shift ;;
        --no-safety-backup) SAFETY_BACKUP=0; shift ;;
        --env-file) [ $# -ge 2 ] || die "--env-file needs a file"; ENV_FILE="$2"; shift 2 ;;
        -h|--help) sed -n '2,27p' "$0"; trap - EXIT; exit 0 ;;
        -*) die "unknown option: $1" ;;
        *) [ -z "$ARCHIVE" ] || die "only one backup file"; ARCHIVE="$1"; shift ;;
    esac
done
[ -n "$ARCHIVE" ] || die "usage: scripts/restore.sh BACKUP.tar.gz [--wipe] [--yes] [--allow-production] [--no-safety-backup]"
[ -f "$ARCHIVE" ] && [ -r "$ARCHIVE" ] || die "backup is missing or unreadable: $ARCHIVE"
[ -f "$ENV_FILE" ] && [ -r "$ENV_FILE" ] || die "env file is missing or unreadable: $ENV_FILE"
for tool in php mysql tar gzip sha256sum find; do
    command -v "$tool" >/dev/null 2>&1 || die "missing tool: $tool"
done

# ── 2. Environment (values travel base64-encoded through a pipe; never argv, never printed) ──
read_env() {
    php -r '
        require $argv[1] . "/vendor/autoload.php";
        \App\Engine\EnvLoader::load($argv[2]);
        foreach (["DB_CONNECTION", "DB_HOST", "DB_PORT", "DB_DATABASE", "DB_USERNAME", "DB_PASSWORD", "APP_ENV"] as $k) {
            echo $k, "=", base64_encode((string) ($_ENV[$k] ?? "")), "\n";
        }
    ' "$ROOT" "$ENV_FILE"
}
DB_CONNECTION="" DB_HOST="" DB_PORT="" DB_USERNAME="" DB_PASSWORD="" APP_ENV=""
while IFS= read -r line; do
    key="${line%%=*}"
    case "$key" in DB_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD|APP_ENV) ;; *) continue ;; esac
    printf -v "$key" '%s' "$(printf '%s' "${line#*=}" | base64 -d)"
done < <(read_env)

# ── 3. Production guard (fail closed: the installer writes no APP_ENV) ──
APP_ENV_LC="$(printf '%s' "$APP_ENV" | tr '[:upper:]' '[:lower:]')"
case "$APP_ENV_LC" in
    local|development|dev|testing|test|staging) IS_PRODUCTION=0 ;;
    *) IS_PRODUCTION=1 ;;
esac
if [ "$IS_PRODUCTION" -eq 1 ]; then
    [ "$ALLOW_PRODUCTION" -eq 1 ] || die "APP_ENV='${APP_ENV:-<empty>}' counts as production: refusing to restore. Pass --allow-production if this is really intended."
    if [ "$YES" -eq 1 ]; then say "--yes is ignored in production: the database name must be typed."; fi
    YES=0
fi

# ── 4. Database settings ──
[ "${DB_CONNECTION:-mysql}" = "mysql" ] || die "only DB_CONNECTION=mysql is supported"
[[ "$DB_DATABASE" =~ ^[A-Za-z0-9_]{1,64}$ ]] || die "DB_DATABASE must be 1-64 characters of A-Z, a-z, 0-9 and _"
case "$(printf '%s' "$DB_DATABASE" | tr '[:upper:]' '[:lower:]')" in
    mysql|information_schema|performance_schema|sys) die "refusing to touch the system database '$DB_DATABASE'" ;;
esac
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
[[ "$DB_HOST" =~ ^[A-Za-z0-9._:-]+$ ]] || die "DB_HOST contains unexpected characters"
[[ "$DB_PORT" =~ ^[0-9]{1,5}$ ]] || die "DB_PORT must be a number"
[[ "$DB_USERNAME" =~ ^[A-Za-z0-9._@-]{1,80}$ ]] || die "DB_USERNAME contains unexpected characters"
case "$DB_PASSWORD" in *$'\n'*|*$'\r'*) die "DB_PASSWORD contains a line break" ;; esac

# ── 5. Paths ──
[ ! -L "$UPLOADS" ] || die "public/uploads is a symbolic link; refusing"
[ -d "$UPLOADS" ] || die "public/uploads does not exist: $UPLOADS"
[ -d "$ROOT/storage" ] && [ ! -L "$ROOT/storage" ] || die "storage/ is missing or a symbolic link"

WORK="$(mktemp -d)"
# Option file (0600) keeps the password off the command line; \ and " are escaped.
esc() { local v="${1//\\/\\\\}"; printf '%s' "${v//\"/\\\"}"; }
{
    echo "[client]"
    echo "host=\"$(esc "$DB_HOST")\""
    echo "port=$DB_PORT"
    echo "user=\"$(esc "$DB_USERNAME")\""
    echo "password=\"$(esc "$DB_PASSWORD")\""
} > "$WORK/my.cnf"
sql() { mysql --defaults-extra-file="$WORK/my.cnf" --batch --skip-column-names "$DB_DATABASE" "$@"; }

# ── 6. Archive: integrity and a strict member whitelist BEFORE anything is extracted ──
gzip -t "$ARCHIVE" 2>/dev/null || die "backup is not a valid gzip file (damaged or truncated)"

# check_members LISTING_FILE VERBOSE_LISTING_FILE NAME_REGEX: regular files and directories only,
# every name must match NAME_REGEX (which excludes absolute paths, '..' and dot-files).
check_members() {
    local names="$1" verbose="$2" regex="$3" n v
    [ "$(wc -l < "$names")" -eq "$(wc -l < "$verbose")" ] || die "$4: unreadable member list"
    if grep -Evq '^[-d]' "$verbose"; then
        die "$4: contains links or special files: $(grep -Ev '^[-d]' "$verbose" | head -n1)"
    fi
    while IFS= read -r n; do
        [[ "$n" =~ $regex ]] || die "$4: unsafe or unexpected path: $n"
    done < "$names"
}

tar -tzf "$ARCHIVE" > "$WORK/outer.names" 2>/dev/null || die "backup archive cannot be listed"
tar -tzvf "$ARCHIVE" > "$WORK/outer.verbose" 2>/dev/null || die "backup archive cannot be listed"
OUTER_DIR="$(head -n1 "$WORK/outer.names")"
OUTER_DIR="${OUTER_DIR%%/*}"
[[ "$OUTER_DIR" =~ ^dipsbooking-[0-9]{8}-[0-9]{6}Z$ ]] || die "not a DipsBooking backup (unexpected top directory: $OUTER_DIR)"
check_members "$WORK/outer.names" "$WORK/outer.verbose" "^${OUTER_DIR}/(MANIFEST|database\.sql|uploads\.tar\.gz)?$" "backup archive"
for member in MANIFEST database.sql uploads.tar.gz; do
    grep -qx "$OUTER_DIR/$member" "$WORK/outer.names" || die "backup archive has no $member"
done

mkdir "$WORK/x"
tar -C "$WORK/x" --no-same-owner --no-same-permissions -xzf "$ARCHIVE"
SRC="$WORK/x/$OUTER_DIR"
[ -z "$(find "$WORK/x" -type l -print -quit)" ] || die "backup archive unpacked a symbolic link"

grep -qx 'format=dipsbooking-backup-1' "$SRC/MANIFEST" || die "unknown backup format"
for f in database.sql uploads.tar.gz; do
    want="$(sed -n "s/^sha256 \([0-9a-f]\{64\}\)  $(printf '%s' "$f" | sed 's/\./\\./g')\$/\1/p" "$SRC/MANIFEST")"
    [ -n "$want" ] || die "MANIFEST has no checksum for $f"
    have="$(sha256sum "$SRC/$f" | cut -d' ' -f1)"
    [ "$want" = "$have" ] || die "checksum mismatch for $f: backup is damaged"
done

DUMP="$SRC/database.sql"
[ -s "$DUMP" ] || die "database dump is empty"
tail -n 3 "$DUMP" | grep -q '^-- Dump completed' || die "database dump is truncated (no '-- Dump completed' trailer)"
# The dump may only change the target database: no USE/CREATE/DROP DATABASE, no account or
# file statements, and no mysql client commands (system, source, tee, connect …).
if grep -Eiq '^[[:space:]]*(/\*![0-9]*[[:space:]]*)?(use[[:space:]]|(create|drop|alter)[[:space:]]+(database|schema|user)|grant[[:space:]]|revoke[[:space:]]|rename[[:space:]]+user|set[[:space:]]+password|install[[:space:]]+(plugin|component)|load[[:space:]]+(data|xml)|system[[:space:]]|source[[:space:]]|tee[[:space:]]|connect[[:space:]]|pager[[:space:]]|edit\b)' "$DUMP" \
   || grep -Eiq 'into[[:space:]]+(out|dump)file' "$DUMP" \
   || grep -Eq '(^|[^\\])(\\\\)*\\[!.TuC]' "$DUMP"; then
    die "database dump contains statements outside the target database or client commands; refusing"
fi

gzip -t "$SRC/uploads.tar.gz" 2>/dev/null || die "uploads archive is damaged"
tar -tzf "$SRC/uploads.tar.gz" > "$WORK/up.names" 2>/dev/null || die "uploads archive cannot be listed"
tar -tzvf "$SRC/uploads.tar.gz" > "$WORK/up.verbose" 2>/dev/null || die "uploads archive cannot be listed"
# ./ followed by path components that start with a letter, digit or _ (so no '..', no dot-files
# such as .htaccess, no absolute path) and contain only [A-Za-z0-9._-].
check_members "$WORK/up.names" "$WORK/up.verbose" '^\./(([A-Za-z0-9_][A-Za-z0-9._-]*/)*[A-Za-z0-9_][A-Za-z0-9._-]*/?)?$' "uploads archive"
mkdir "$WORK/uploads"
tar -C "$WORK/uploads" --no-same-owner --no-same-permissions -xzf "$SRC/uploads.tar.gz"
[ -z "$(find "$WORK/uploads" ! -type f ! -type d -print -quit)" ] || die "uploads archive unpacked something other than files and directories"
# The script's umask (077) would make them unreadable for the web server; normalise the
# modes (no execute or setuid bits on files) instead of trusting the archive's.
find "$WORK/uploads" -type d -exec chmod 0755 -- {} +
find "$WORK/uploads" -type f -exec chmod 0644 -- {} +

# ── 7. Target: connection, contents ──
[ "$(sql -e 'SELECT DATABASE()')" = "$DB_DATABASE" ] || die "connected, but not to database '$DB_DATABASE'"
TABLES="$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")"
UPLOAD_ENTRIES="$(find "$UPLOADS" -mindepth 1 -maxdepth 1 ! -name '.htaccess' | wc -l | tr -d ' ')"
NON_EMPTY=0
if [ "$TABLES" -gt 0 ] || [ "$UPLOAD_ENTRIES" -gt 0 ]; then NON_EMPTY=1; fi

say "backup    $ARCHIVE"
sed -n 's/^\(created_at\|app_version\|db_version\|database\)=\(.*\)$/restore:   \1 = \2/p' "$SRC/MANIFEST"
say "TARGET    database '$DB_DATABASE' on $DB_HOST:$DB_PORT as '$DB_USERNAME' (APP_ENV=${APP_ENV:-<empty>}) — $TABLES table(s)"
say "TARGET    uploads  $UPLOADS — $UPLOAD_ENTRIES entr(y/ies)"
if [ "$NON_EMPTY" -eq 1 ]; then
    [ "$WIPE" -eq 1 ] || die "target is not empty. Restore into an empty database and uploads folder, or pass --wipe."
    say "PLAN      --wipe: drop ALL $TABLES table(s)/view(s) of '$DB_DATABASE' only; move current uploads to storage/restore-trash/"
    if [ "$SAFETY_BACKUP" -eq 1 ]; then
        say "PLAN      first a safety backup of the current state into storage/backups/pre-restore/"
    else
        say "PLAN      no safety backup (--no-safety-backup)"
    fi
fi
say "PLAN      load the dump into '$DB_DATABASE', then unpack the uploads into $UPLOADS"

# ── 8. Confirmation (also with --wipe) ──
if [ "$YES" -eq 1 ]; then
    say "confirmed by --yes"
else
    [ -t 0 ] || die "confirmation needed: run in a terminal, or pass --yes (not accepted in production)"
    printf "restore: type the database name (%s) to continue: " "$DB_DATABASE"
    read -r answer
    [ "$answer" = "$DB_DATABASE" ] || die "confirmation did not match"
fi

# ════ Destructive part: everything above has passed ════

# ── 9. Safety backup of the current state ──
if [ "$NON_EMPTY" -eq 1 ] && [ "$SAFETY_BACKUP" -eq 1 ]; then
    STAGE="safety-backup"
    SAFETY_DIR="$ROOT/storage/backups/pre-restore"
    bash "$ROOT/scripts/backup.sh" --dest "$SAFETY_DIR" --retention-days 0 --env-file "$ENV_FILE" | sed 's/^/restore: [safety] /'
    SAFETY_FILE="$(ls -1t "$SAFETY_DIR"/dipsbooking-*.tar.gz | head -n1)"
    [ -s "$SAFETY_FILE" ] || die "safety backup missing"
fi

# ── 10. Drop the target's tables and views (fully qualified, this database only) ──
if [ "$TABLES" -gt 0 ]; then
    STAGE="dropping"
    {
        echo "SET FOREIGN_KEY_CHECKS = 0;"
        sql -e "SELECT CONCAT('DROP VIEW IF EXISTS \`$DB_DATABASE\`.\`', REPLACE(table_name, '\`', '\`\`'), '\`;')
                FROM information_schema.views WHERE table_schema = DATABASE()"
        sql -e "SELECT CONCAT('DROP TABLE IF EXISTS \`$DB_DATABASE\`.\`', REPLACE(table_name, '\`', '\`\`'), '\`;')
                FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        echo "SET FOREIGN_KEY_CHECKS = 1;"
    } > "$WORK/drop.sql"
    if grep -Ev '^(SET FOREIGN_KEY_CHECKS = [01];|DROP (VIEW|TABLE) IF EXISTS `'"$DB_DATABASE"'`\.`.*`;)$' "$WORK/drop.sql" | grep -q .; then
        die "generated DROP list failed its own check"
    fi
    sql < "$WORK/drop.sql"
    say "dropped $TABLES table(s)/view(s) of '$DB_DATABASE'"
fi

# ── 11. Move the current uploads aside ──
if [ "$UPLOAD_ENTRIES" -gt 0 ]; then
    STAGE="uploads-moved"
    TRASH="$ROOT/storage/restore-trash/$(date -u +%Y%m%d-%H%M%SZ)-uploads"
    mkdir -p "$TRASH"
    find "$UPLOADS" -mindepth 1 -maxdepth 1 ! -name '.htaccess' -exec mv -t "$TRASH" -- {} +
    say "previous uploads moved to $TRASH"
fi

# ── 12. Load the dump (only the named database; no client file/shell commands where supported) ──
STAGE="loading"
LOAD_FLAGS=(--one-database)
if mysql --help 2>/dev/null | grep -q -- '--sandbox'; then LOAD_FLAGS+=(--sandbox); fi
if mysql --help 2>/dev/null | grep -q -- '--system-command'; then LOAD_FLAGS+=(--system-command=OFF); fi
say "loading database"
mysql --defaults-extra-file="$WORK/my.cnf" "${LOAD_FLAGS[@]}" "$DB_DATABASE" < "$DUMP"

# ── 13. Place the uploads ──
STAGE="uploads"
say "placing uploads"
find "$WORK/uploads" -mindepth 1 -maxdepth 1 -exec mv -t "$UPLOADS" -- {} +

STAGE="done"
say "done. db_version = $(sql -e "SELECT \`value\` FROM \`settings\` WHERE \`key\` = 'db_version'" 2>/dev/null || echo '?')"
say "next: check storage/keys/ and .env belong to this installation, fix uploads ownership for the web user, re-enable cron."

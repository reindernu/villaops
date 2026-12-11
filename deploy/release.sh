#!/usr/bin/env bash
# Server-side release script — called via SSH by GitHub Actions after source rsync.
# Args: $1 = base path (e.g. /var/www/villaops/staging)
#       $2 = environment (staging | production)
set -euo pipefail
umask 002

BASE=$1
ENV=$2
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
RELEASE_DIR="$BASE/releases/$TIMESTAMP"
SHARED_DIR="$BASE/shared"
CURRENT="$BASE/current"
BACKUP_DIR="$BASE/backups"
SRC_DIR="/tmp/villaops-src-${ENV}"

# ── Maintenance-mode guard ────────────────────────────────────────────────────
# If the script fails after artisan down, the site stays in maintenance.
# The trap prints a message; it never lifts maintenance mode.
DOWN=false
on_error() {
    if $DOWN; then
        echo "ERROR: Deploy failed after maintenance mode started. The site stays in maintenance. See deploy/README.md, section Failed release." >&2
    fi
}
trap on_error ERR

# ── 1. Preflight ──────────────────────────────────────────────────────────────
fail() { echo "ERROR: $*" >&2; exit 1; }

[ -f "$SHARED_DIR/.env" ]              || fail "shared/.env not found."
[ -d "$SHARED_DIR/storage" ]           || fail "shared/storage not found."
[ -f "$HOME/.pgpass" ]                 || fail "~/.pgpass not found."
[ -f "$HOME/.ssh/villaops_extractor" ] || fail "~/.ssh/villaops_extractor not found."

DB_HOST=$(grep "^DB_HOST="     "$SHARED_DIR/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'")
DB_PORT=$(grep "^DB_PORT="     "$SHARED_DIR/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'")
DB_DATABASE=$(grep "^DB_DATABASE=" "$SHARED_DIR/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'")
DB_USERNAME=$(grep "^DB_USERNAME=" "$SHARED_DIR/.env" | cut -d'=' -f2- | tr -d '"' | tr -d "'")

[ "$DB_HOST" = "127.0.0.1" ] \
    || fail "DB_HOST must be 127.0.0.1 (got: ${DB_HOST:-empty}). pg_dump credentials in ~/.pgpass are for 127.0.0.1 only."

case "$ENV" in
    staging)
        [ "$DB_DATABASE" = "villaops_staging" ] \
            || fail "DB_DATABASE must be 'villaops_staging' for staging (got: ${DB_DATABASE:-empty})."
        ;;
    production)
        [ "$DB_DATABASE" = "villaops" ] \
            || fail "DB_DATABASE must be 'villaops' for production (got: ${DB_DATABASE:-empty})."
        ;;
    *)
        fail "Unknown environment: $ENV. Use 'staging' or 'production'."
        ;;
esac

# ── 2. Create release dir and copy uploaded source ────────────────────────────
mkdir -p "$RELEASE_DIR"
rsync -a "$SRC_DIR/" "$RELEASE_DIR/"

# ── 3. Symlinks, dirs, and log file ──────────────────────────────────────────
[ -e "$RELEASE_DIR/api/storage" ] && rm -rf "$RELEASE_DIR/api/storage"
ln -sfn "$SHARED_DIR/storage" "$RELEASE_DIR/api/storage"
ln -sfn "$SHARED_DIR/.env"    "$RELEASE_DIR/api/.env"
mkdir -p "$RELEASE_DIR/api/bootstrap/cache"
chmod g+w "$RELEASE_DIR/api/bootstrap/cache"
touch "$SHARED_DIR/storage/logs/laravel.log"
chmod 664 "$SHARED_DIR/storage/logs/laravel.log"

# ── 4. Composer install ───────────────────────────────────────────────────────
cd "$RELEASE_DIR/api"
GIT_SSH_COMMAND='ssh -i ~/.ssh/villaops_extractor -o IdentitiesOnly=yes' \
    php8.4 "$(which composer)" install --no-dev --optimize-autoloader --no-interaction

# ── 5. PWA build ──────────────────────────────────────────────────────────────
cd "$RELEASE_DIR/pwa"
npm ci
cd "$RELEASE_DIR/pwa/src-pwa"
npm ci
cd "$RELEASE_DIR/pwa"
npm run build
[ -f "$RELEASE_DIR/pwa/dist/pwa/index.html" ] \
    || { echo "ERROR: pwa/dist/pwa/index.html not found after build." >&2; exit 1; }

# ── 6. Storage link and caches ───────────────────────────────────────────────
cd "$RELEASE_DIR/api"
php8.4 artisan storage:link
php8.4 artisan optimize

# ── 7. Enter maintenance mode ─────────────────────────────────────────────────
# From here, any failure keeps the site in maintenance (trap prints the message).
php8.4 artisan down
DOWN=true

# ── 8. Backup database ────────────────────────────────────────────────────────
mkdir -p "$BACKUP_DIR"
pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" "$DB_DATABASE" \
    | gzip > "$BACKUP_DIR/$TIMESTAMP.sql.gz"
if [ ! -s "$BACKUP_DIR/$TIMESTAMP.sql.gz" ]; then
    echo "ERROR: Database backup is empty, aborting." >&2
    false
fi

# ── 9. Migrate and seed roles (RoleSeeder is idempotent) ─────────────────────
php8.4 artisan migrate --force
php8.4 artisan db:seed --class='App\Domains\Identity\Database\Seeders\RoleSeeder' --force

# ── 10. Atomic symlink flip ───────────────────────────────────────────────────
ln -sfn "$RELEASE_DIR" "$BASE/current_new"
mv -T "$BASE/current_new" "$CURRENT"

# ── 11. Reload PHP-FPM ────────────────────────────────────────────────────────
sudo systemctl reload php8.4-fpm

# ── 12. Exit maintenance mode ─────────────────────────────────────────────────
cd "$CURRENT/api"
php8.4 artisan up
DOWN=false

# ── 13. Prune old releases (keep 3) and old backups (keep 5) ─────────────────
CURRENT_RELEASE=$(readlink -f "$CURRENT" 2>/dev/null || true)
ls -1dt "$BASE/releases/"*/ 2>/dev/null | tail -n +4 | grep -Fv "$CURRENT_RELEASE" | xargs -r rm -rf || true
ls -1t  "$BACKUP_DIR/"*.sql.gz 2>/dev/null | tail -n +6 | xargs -r rm -f || true

echo "Deploy complete: release $TIMESTAMP is live."

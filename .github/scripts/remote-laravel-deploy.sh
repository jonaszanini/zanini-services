#!/usr/bin/env bash
#
# Runs on the production server (via SSH) after files have been rsynced.
# Expects DEPLOY_ROOT to be exported by the caller.
#
# If Hostinger's default `php` CLI resolves to an unsupported version, set
# PHP_BIN to the versioned binary, e.g.:
#   PHP_BIN=/opt/alt/php82/usr/bin/php
set -euo pipefail

PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

cd "${DEPLOY_ROOT}"

echo "[deploy] Installing PHP dependencies..."
"${COMPOSER_BIN}" install --no-dev --optimize-autoloader --no-interaction

echo "[deploy] Ensuring .env exists..."
if [ ! -f .env ]; then
  echo "ERROR: .env is missing on the server. Create it once from .env.example and re-run the deploy." >&2
  exit 1
fi

# rsync excludes storage/framework/ and storage/logs/ so runtime files are
# not overwritten. Those directories must still exist for artisan cache/view
# commands (missing compiled-view path becomes "View path not found").
echo "[deploy] Ensuring storage and bootstrap cache directories exist..."
mkdir -p \
  bootstrap/cache \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/testing \
  storage/framework/views \
  storage/logs
chmod -R ug+rwx storage bootstrap/cache || true

echo "[deploy] Clearing stale caches before migrating..."
"${PHP_BIN}" artisan config:clear
"${PHP_BIN}" artisan cache:clear
"${PHP_BIN}" artisan view:clear

echo "[deploy] Running database migrations..."
"${PHP_BIN}" artisan migrate --force

echo "[deploy] Linking storage (no-op if already linked)..."
"${PHP_BIN}" artisan storage:link || true

echo "[deploy] Warming caches..."
"${PHP_BIN}" artisan config:cache
"${PHP_BIN}" artisan route:cache
"${PHP_BIN}" artisan view:cache

echo "[deploy] Fixing storage/bootstrap-cache permissions..."
chmod -R ug+rwx storage bootstrap/cache || true

echo "[deploy] Remote deploy steps completed."

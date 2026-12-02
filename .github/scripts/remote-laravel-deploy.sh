#!/usr/bin/env bash
#
# Runs on the production server (via SSH) after files have been rsynced.
# Expects DEPLOY_ROOT to be exported by the caller.
#
# Hostinger per-site PHP 8.3 CLI (override if your hPanel path differs):
#   PHP_BIN=/opt/alt/php83/usr/bin/php
set -euo pipefail

PHP_BIN="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

[ -x "${PHP_BIN}" ] || { echo "ERROR: PHP_BIN is not executable: ${PHP_BIN}" >&2; exit 1; }
echo "[deploy] PHP: $("${PHP_BIN}" -v | head -1)"

cd "${DEPLOY_ROOT}"

export PATH="$(dirname "${PHP_BIN}"):${PATH}"
echo "[deploy] Installing PHP dependencies (composer on PATH with PHP 8.3)..."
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

#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

BRANCH="${1:-master}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

echo "==> Starting deploy for Missing Box (branch: $BRANCH)"
echo "==> App directory: $APP_DIR"

cleanup() {
    $PHP_BIN artisan up >/dev/null 2>&1 || true
}
trap cleanup EXIT

$PHP_BIN artisan down --retry=60 || true

echo "==> Fetching & pulling latest code from origin/$BRANCH..."
git fetch origin "$BRANCH"
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> Installing Composer dependencies..."
$COMPOSER_BIN install --no-dev --prefer-dist --no-interaction --optimize-autoloader

if command -v npm >/dev/null 2>&1; then
    echo "==> Building frontend assets with Vite..."
    if [ -f package-lock.json ] || [ -f npm-shrinkwrap.json ]; then
        npm ci --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
    npm run build
else
    echo "==> Skipping npm build (npm not found on PATH)"
fi

echo "==> Running database migrations..."
$PHP_BIN artisan migrate --force

echo "==> Refreshing Laravel caches..."
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

$PHP_BIN artisan storage:link 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache || true
$PHP_BIN artisan queue:restart || true

$PHP_BIN artisan up
trap - EXIT

echo "==> Deploy completed at $(date '+%Y-%m-%d %H:%M:%S')"

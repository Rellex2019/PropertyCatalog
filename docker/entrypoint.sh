#!/bin/sh
set -e

cd /var/www/html

rm -f bootstrap/cache/config.php bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/routes-v7.php

DB_PATH="${DB_DATABASE:-/var/lib/propertycatalog/database.sqlite}"
SEED_MARKER="$(dirname "$DB_PATH")/.seeded-$(basename "$DB_PATH")"

mkdir -p "$(dirname "$DB_PATH")"
touch "$DB_PATH"

if [ ! -f .env ]; then
    cp .env.example .env
fi

set_env() {
    key="$1"
    value="$2"
    if grep -q "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '%s=%s\n' "$key" "$value" >> .env
    fi
}

set_env APP_NAME "${APP_NAME:-Ksenia Homes}"
set_env APP_ENV "${APP_ENV:-production}"
set_env APP_DEBUG "${APP_DEBUG:-false}"
set_env APP_URL "${APP_URL:-http://localhost:8000}"
set_env DB_CONNECTION sqlite
set_env DB_DATABASE "$DB_PATH"
set_env SESSION_DRIVER database
set_env CACHE_STORE database
set_env QUEUE_CONNECTION database
set_env VITE_APP_NAME "${APP_NAME:-Ksenia Homes}"

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

php artisan migrate --force

if [ ! -f "$SEED_MARKER" ]; then
    php artisan db:seed --force
    touch "$SEED_MARKER"
fi

php artisan storage:link --force
php artisan config:clear
php artisan view:clear

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/propertycatalog.conf

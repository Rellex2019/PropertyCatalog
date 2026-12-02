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
    file_value="$value"
    case "$value" in
        *[[:space:]#\"]*) file_value="\"$value\"" ;;
    esac
    if grep -q "^${key}=" .env; then
        __SETENV_K="$key" __SETENV_V="$file_value" awk '
            $0 ~ "^"ENVIRON["__SETENV_K"]"=" {print ENVIRON["__SETENV_K"]"="ENVIRON["__SETENV_V"]; next}
            {print}
        ' .env > .env.tmp && mv .env.tmp .env
        unset __SETENV_K __SETENV_V
    else
        printf '%s=%s\n' "$key" "$file_value" >> .env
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
set_env MAIL_FROM_ADDRESS "${MAIL_FROM_ADDRESS:-ms.thekirz@gmail.com}"
set_env LEGAL_OPERATOR_NAME "${LEGAL_OPERATOR_NAME:-ИП Зятчина Ксения Николаевна}"
set_env LEGAL_OPERATOR_INN "${LEGAL_OPERATOR_INN:-300601217920}"
set_env LEGAL_OPERATOR_OGRNIP "${LEGAL_OPERATOR_OGRNIP:-323300000027323}"
set_env LEGAL_OPERATOR_EMAIL "${LEGAL_OPERATOR_EMAIL:-ms.thekirz@gmail.com}"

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
php artisan cache:clear
php artisan view:clear

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/propertycatalog.conf

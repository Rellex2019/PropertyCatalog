#!/bin/sh
set -e

cd /var/www/html

rm -f bootstrap/cache/config.php bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/routes-v7.php

DB_CONNECTION="${DB_CONNECTION:-pgsql}"
DB_HOST="${DB_HOST:-postgres}"
DB_PORT="${DB_PORT:-5432}"
DB_DATABASE_NAME="${DB_DATABASE:-property_catalog}"
DB_USERNAME_NAME="${DB_USERNAME:-property_catalog}"
DB_PASSWORD_VALUE="${DB_PASSWORD:-property_catalog}"
# ?????? ??????????? ???????? ? storage (volume), ????? ?? ?????????? ???????? ????? ???????????? ??????????.
SEED_MARKER="/var/www/html/storage/app/.seeded-${DB_CONNECTION}-${DB_DATABASE_NAME}"
mkdir -p /var/lib/propertycatalog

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
set_env DB_CONNECTION "$DB_CONNECTION"
set_env DB_HOST "$DB_HOST"
set_env DB_PORT "$DB_PORT"
set_env DB_DATABASE "$DB_DATABASE_NAME"
set_env DB_USERNAME "$DB_USERNAME_NAME"
set_env DB_PASSWORD "$DB_PASSWORD_VALUE"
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

if [ "$DB_CONNECTION" = "pgsql" ]; then
    echo "Waiting for PostgreSQL at $DB_HOST:$DB_PORT..."
    export DB_HOST DB_PORT DB_DATABASE="$DB_DATABASE_NAME" DB_USERNAME="$DB_USERNAME_NAME" DB_PASSWORD="$DB_PASSWORD_VALUE"
    until php -r 'try { new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); }' >/dev/null 2>&1; do
        sleep 2
    done
fi

php artisan migrate --force

mkdir -p "$(dirname "$SEED_MARKER")"
if [ ! -f "$SEED_MARKER" ]; then
    php artisan db:seed --force
    touch "$SEED_MARKER"
fi

php artisan storage:link --force
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Возвращаем владельца www-data на runtime-директории после artisan-команд, запущенных от root.
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/lib/propertycatalog

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/propertycatalog.conf

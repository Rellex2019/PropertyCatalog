# syntax=docker/dockerfile:1
FROM php:8.4-cli-bookworm AS php-base

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libpq-dev \
        libsqlite3-dev \
        libstdc++6 \
        libzip-dev \
        supervisor \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && rm -f /usr/local/etc/php/conf.d/docker-php-ext-gd.ini /usr/local/lib/php/extensions/*/gd.so \
    && docker-php-ext-install -j"$(nproc)" gd \
    && (php -m | grep -qi '^bcmath$' || docker-php-ext-install bcmath) \
    && (php -m | grep -qi '^intl$' || docker-php-ext-install intl) \
    && (php -m | grep -qi '^mbstring$' || docker-php-ext-install mbstring) \
    && (php -m | grep -qi '^pcntl$' || docker-php-ext-install pcntl) \
    && (php -m | grep -qi '^pdo_pgsql$' || docker-php-ext-install pdo_pgsql) \
    && (php -m | grep -qi '^pdo_sqlite$' || docker-php-ext-install pdo_sqlite) \
    && (php -m | grep -qi '^zip$' || docker-php-ext-install zip) \
    && php -r 'if (!function_exists("imagewebp") || !function_exists("imagejpeg")) { fwrite(STDERR, "GD missing webp/jpeg\n"); exit(1); }' \
    && rm -rf /var/lib/apt/lists/*

# ВРЕМЕННО (VPS 1 ГБ RAM): консервативные лимиты, чтобы не словить OOM (PHP воркеры + Postgres + Caddy + SSR).
# На более мощном сервере: увеличить memory_limit (например 256M-512M) и при необходимости max_file_uploads.
RUN printf 'upload_max_filesize=12M\npost_max_size=25M\nmemory_limit=128M\nmax_file_uploads=20\n' > /usr/local/etc/php/conf.d/zz-uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM php-base AS vendor

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress --no-scripts

COPY . .
RUN composer dump-autoload --optimize --no-dev

FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor

RUN npm run build && npm run build:ssr

# ВРЕМЕННО (VPS 1 ГБ RAM): оставляем полный node_modules для простого запуска SSR.
# На более мощном сервере / позже: поставить отдельный prod-only node_modules для SSR
# (npm ci --omit=dev в отдельной стадии) или вынести SSR в отдельный node-контейнер.
FROM php-base

ENV APP_ENV=production \
    APP_DEBUG=false

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY --from=assets /app/bootstrap/ssr ./bootstrap/ssr
COPY --from=assets /app/node_modules ./node_modules
# Бинарник Node копируется из node:22-bookworm-slim в php:8.4-cli-bookworm (одинаковая база Debian).
# На более мощном сервере / позже: лучше отдельный SSR-контейнер (node image), чтобы уменьшить связность и нагрузку по памяти.
COPY --from=assets /usr/local/bin/node /usr/local/bin/node
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/supervisord.conf /etc/supervisor/conf.d/propertycatalog.conf

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/lib/propertycatalog \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/lib/propertycatalog

EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
  CMD php -r '$c=@stream_context_create(["http"=>["timeout"=>3]]); $r=@file_get_contents("http://127.0.0.1:8000/up", false, $c); exit($r !== false ? 0 : 1);'

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

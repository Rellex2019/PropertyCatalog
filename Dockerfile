FROM php:8.4-cli-bookworm AS php-base

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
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
    && (php -m | grep -qi '^pdo_sqlite$' || docker-php-ext-install pdo_sqlite) \
    && (php -m | grep -qi '^zip$' || docker-php-ext-install zip) \
    && php -r 'if (!function_exists("imagewebp") || !function_exists("imagejpeg")) { fwrite(STDERR, "GD missing webp/jpeg\n"); exit(1); }' \
    && rm -rf /var/lib/apt/lists/*

RUN printf 'upload_max_filesize=12M\npost_max_size=25M\nmemory_limit=256M\nmax_file_uploads=20\n' > /usr/local/etc/php/conf.d/zz-uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM php-base AS vendor

COPY . .

RUN composer install --no-interaction --prefer-dist --optimize-autoloader --no-progress

FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci --no-audit --no-fund

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor

RUN npm run build && npm run build:ssr

FROM php-base

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_URL=http://localhost:8000 \
    PHP_CLI_SERVER_WORKERS=4

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY --from=assets /app/bootstrap/ssr ./bootstrap/ssr
COPY --from=assets /app/node_modules ./node_modules
COPY --from=assets /usr/local/bin/node /usr/local/bin/node
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/supervisord.conf /etc/supervisor/conf.d/propertycatalog.conf

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/lib/propertycatalog \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/lib/propertycatalog

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

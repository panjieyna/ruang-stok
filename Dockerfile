FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'memory_limit = 512M\nexpose_php = Off\n' > "$PHP_INI_DIR/conf.d/ruang-stok.ini" \
    && install-php-extensions exif gd opcache pdo_mysql zip

WORKDIR /app


FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

COPY . .
RUN mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && composer dump-autoload --no-dev --classmap-authoritative


# Tailwind also scans vendor views, so the assets are built after Composer has run.
FROM node:24-bookworm-slim AS assets

WORKDIR /app
COPY --from=dependencies /app ./
RUN npm ci --ignore-scripts --no-audit --no-fund && npm run build


FROM base AS runtime

COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY Caddyfile /etc/frankenphp/Caddyfile

RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

# Secrets such as APP_KEY, DB_* and STORAGE_* come from the Vercel project settings.
ENV PORT=80 \
    APP_NAME="Ruang Stok" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=id \
    APP_FALLBACK_LOCALE=en \
    FORCE_HTTPS=true \
    TRUSTED_PROXIES="*" \
    SESSION_SECURE_COOKIE=true \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=mysql \
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    PUBLIC_DISK_DRIVER=cloud \
    LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=cloud

USER www-data

RUN php artisan view:cache

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

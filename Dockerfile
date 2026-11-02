# syntax=docker/dockerfile:1

# Vendor: production PHP dependencies and an optimised autoloader.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts --ignore-platform-req=ext-*

# Assets: the Wayfinder Vite plugin runs artisan, so this stage needs PHP and Node.
FROM dunglas/frankenphp:php8.5-bookworm AS assets
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
WORKDIR /app
COPY --from=vendor /app /app
RUN mkdir -p storage/logs storage/framework/views \
    && npm ci --no-audit --no-fund \
    && VITE_APP_NAME="Headscale UI" HEADSCALE_DRIVER=fake APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= npm run build

# Runtime: Octane on FrankenPHP as a non-root user. No config is cached here,
# because the environment isn't known until the container starts.
FROM dunglas/frankenphp:php8.5-alpine AS runtime
LABEL app=headscale-ui
RUN install-php-extensions pcntl \
    && apk add --no-cache curl \
    && apk add --no-cache --virtual .setcap libcap-setcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del .setcap \
    && addgroup -S app \
    && adduser -S -G app app
WORKDIR /app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
RUN rm -rf public/hot .env \
    && mkdir -p data bootstrap/cache storage/logs storage/framework/views \
    && cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php \
    && HEADSCALE_DRIVER=fake php artisan package:discover \
    && ln -s /app/storage/app/public public/storage \
    && chown -R app:app data storage bootstrap/cache /data/caddy /config/caddy \
    && chmod +x docker/entrypoint.sh
ARG APP_VERSION=dev
LABEL org.opencontainers.image.title=headscale-ui \
    org.opencontainers.image.version=$APP_VERSION
USER app
EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up > /dev/null || exit 1
ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000", "--workers=2", "--max-requests=500"]

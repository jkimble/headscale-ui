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

# s6-overlay: the process supervisor, pinned by checksum. The noarch archive
# holds its scripts and the other one the binaries for the server's CPU.
FROM scratch AS s6-amd64
ADD --checksum=sha256:e6befcc96a437a3831386ecfc51808c5d3e939dc5fe3c02ae9284599e8aa2408 \
    https://github.com/just-containers/s6-overlay/releases/download/v3.2.3.2/s6-overlay-x86_64.tar.xz /s6-overlay-arch.tar.xz

FROM scratch AS s6-arm64
ADD --checksum=sha256:b17f17a82e7a515c682a91edaf2ffdabb73f891981b6c1fd712115693a2f8b4c \
    https://github.com/just-containers/s6-overlay/releases/download/v3.2.3.2/s6-overlay-aarch64.tar.xz /s6-overlay-arch.tar.xz

FROM s6-${TARGETARCH} AS s6
ADD --checksum=sha256:5379750ed30a84bbd2e2dd74847ba6b5bd29cd0b2e3ea2ec58049b57eb2eda12 \
    https://github.com/just-containers/s6-overlay/releases/download/v3.2.3.2/s6-overlay-noarch.tar.xz /s6-overlay-noarch.tar.xz

# Runtime: Octane on FrankenPHP as a non-root user. No config is cached here,
# because the environment isn't known until the container starts.
FROM dunglas/frankenphp:php8.5-alpine AS runtime
LABEL app=headscale-ui
RUN --mount=from=s6,target=/s6 \
    tar -C / -Jxpf /s6/s6-overlay-noarch.tar.xz \
    && tar -C / -Jxpf /s6/s6-overlay-arch.tar.xz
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
    && cp -R docker/s6-overlay/. /etc/s6-overlay/ \
    && chown -R app:app data storage bootstrap/cache /data/caddy /config/caddy /run \
    && chmod +x docker/entrypoint.sh docker/with-prefix \
        /etc/s6-overlay/s6-rc.d/*/run /etc/s6-overlay/s6-rc.d/web/finish
ARG APP_VERSION=dev
ARG APP_REVISION=unknown
ARG APP_CREATED=unknown
# The source label links the package on GHCR to its GitHub repository. The
# url, vendor and created labels replace the ones inherited from FrankenPHP.
LABEL org.opencontainers.image.title=headscale-ui \
    org.opencontainers.image.description="A web dashboard for headscale, the self-hosted Tailscale control server" \
    org.opencontainers.image.source=https://github.com/jkimble/headscale-ui \
    org.opencontainers.image.url=https://github.com/jkimble/headscale-ui \
    org.opencontainers.image.vendor=jkimble \
    org.opencontainers.image.licenses=MIT \
    org.opencontainers.image.version=$APP_VERSION \
    org.opencontainers.image.revision=$APP_REVISION \
    org.opencontainers.image.created=$APP_CREATED
# s6-overlay runs unprivileged, which is why /run belongs to the app user. It
# passes the container's environment to the processes, stops the container if
# one of them can't be started, logs only warnings, and waits one second for
# stragglers at the end of a shutdown.
ENV S6_KEEP_ENV=1 \
    S6_BEHAVIOUR_IF_STAGE2_FAILS=2 \
    S6_VERBOSITY=1 \
    S6_KILL_GRACETIME=1000
USER app
EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up > /dev/null || exit 1
# With no command, the container runs the web server, the queue worker and the
# scheduler. Given a command, it runs only that.
ENTRYPOINT ["/app/docker/entrypoint.sh"]

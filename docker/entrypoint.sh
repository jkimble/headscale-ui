#!/bin/sh
# Prepares every container. Only the web container migrates, and any failure
# stops the container rather than starting a half-working app.
set -eu

mkdir -p \
    storage/app/public \
    storage/backups \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

touch "${DB_DATABASE:-/app/data/database.sqlite}"

case "$*" in
    *octane:start*) php artisan migrate --force ;;
esac

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link 2>/dev/null || true

exec "$@"

#!/bin/sh
# Prepares the container, then starts it. With no command, one container runs
# the web server, the queue worker and the scheduler under s6-overlay. Given a
# command, it runs only that, for anyone who wants the processes split up.
# Any failure here stops the container rather than starting a half-working app.
set -eu

mkdir -p \
    storage/app/public \
    storage/backups \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

touch "${DB_DATABASE:-/app/data/database.sqlite}"

# Migrations run once, before anything starts. A container given its own
# command leaves them to the one running the web server.
case "${*:-octane:start}" in
    *octane:start*) php artisan migrate --force ;;
esac

php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "$#" -eq 0 ]; then
    exec /init
fi

exec "$@"

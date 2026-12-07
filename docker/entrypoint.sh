#!/bin/sh
set -eu

if [ "$(id -u)" = 0 ]; then
    printf '%s\n' 'Run this container as the non-root app user configured in the image.' >&2
    exit 1
fi

if [ ! -w /data ]; then
    printf '%s\n' '/data must be writable by app (UID/GID 10001); use a new Tugas 5 volume.' >&2
    exit 1
fi

mkdir -p /data storage/app/private storage/app/public \
    storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache

# Keep the demo key across restarts without baking it into the image or logs.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s /data/app.key ]; then
        (umask 077; php -r 'file_put_contents("/data/app.key", "base64:".base64_encode(random_bytes(32)));')
    fi
    APP_KEY="$(cat /data/app.key)"
    export APP_KEY
fi

if [ "${DB_CONNECTION:-}" != sqlite ]; then
    printf '%s\n' 'This demo entrypoint requires DB_CONNECTION=sqlite.' >&2
    exit 1
fi

case "$DB_DATABASE" in
    /data/*) ;;
    *) printf '%s\n' 'Use an absolute DB_DATABASE path inside /data.' >&2; exit 1 ;;
esac
mkdir -p "$(dirname "$DB_DATABASE")"
if [ ! -f "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi

php artisan migrate --force --no-interaction
# DatabaseSeeder uses firstOrCreate, so restarting does not duplicate tasks.
php artisan db:seed --force --no-interaction

exec "$@"

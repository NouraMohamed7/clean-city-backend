#!/bin/sh
set -e

PORT="${PORT:-8080}"

# The official image listens on 80; platforms route to $PORT.
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Env vars only exist at run time, so the config cache is built here, not at
# build time.
php artisan config:cache
php artisan view:cache || true

# Apply migrations on boot (single instance on the free plan). Set
# RUN_MIGRATIONS=false to skip.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

# Only useful for the local public disk; object storage needs no symlink.
if [ "${UPLOADS_DISK:-public}" = "public" ]; then
    php artisan storage:link || true
fi

exec apache2-foreground

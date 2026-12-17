#!/usr/bin/env sh
set -eu

mkdir -p /var/www/html/storage/app/public \
         /var/www/html/storage/framework/cache \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

if [ ! -e /var/www/html/public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

exec "$@"

#!/bin/sh
set -e

mkdir -p storage/app/public/artwork storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true

if [ ! -e public/storage ]; then
    php artisan storage:link --force || true
fi

rm -f bootstrap/cache/*.php
php artisan package:discover --ansi || true
php artisan filament:assets || true

exec "$@"

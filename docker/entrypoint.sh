#!/bin/sh
set -eu
export DB_PASSWORD="$(cat /run/seats/db-password)"
export APP_KEY="$(cat /run/seats/app-key)"
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan migrate --force
php artisan db:seed --force
exec "$@"

#!/bin/sh
set -e

PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan view:cache
php artisan migrate --force || echo "MIGRATION FAILED: check the DB_ settings"

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
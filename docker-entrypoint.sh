#!/bin/sh
set -e
sed -i "s/^Listen 80/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/app && echo installed > storage/app/.app_installed
php artisan package:discover --ansi || true
php artisan config:clear || true
(php artisan migrate --force; php artisan db:seed --force) > storage/logs/migrate.log 2>&1 &
exec "$@"

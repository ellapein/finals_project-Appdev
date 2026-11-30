#!/bin/sh
set -e

# Hosting platforms tell us which port to listen on (Render uses $PORT)
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
php artisan config:clear
php artisan migrate --force

# Demo accounts are added only when the database is still empty (set SEED_DEMO=false to skip)
if [ "${SEED_DEMO:-true}" = "true" ]; then
  php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground

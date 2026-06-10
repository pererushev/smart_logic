#!/bin/sh
set -e

php artisan config:clear
php artisan migrate --force
php artisan l5-swagger:generate || true

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf

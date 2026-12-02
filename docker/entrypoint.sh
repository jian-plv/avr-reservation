#!/bin/sh
set -eu
cd /var/www/html
php artisan migrate --force
php artisan app:bootstrap-admin
php artisan optimize
exec apache2-foreground

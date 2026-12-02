#!/bin/sh
set -eu
# Render generates a base64-encoded 256-bit value; Laravel requires the base64: marker.
if [ -n "${APP_KEY:-}" ]; then
    case "$APP_KEY" in
        base64:*) ;;
        *)
            decoded_key_length=$(php -r '$key = base64_decode($argv[1], true); echo $key === false ? 0 : strlen($key);' "$APP_KEY")
            if [ "$decoded_key_length" = "32" ]; then
                export APP_KEY="base64:$APP_KEY"
            fi
            ;;
    esac
fi
cd /var/www/html
php artisan migrate --force
php artisan app:bootstrap-admin
php artisan optimize
exec apache2-foreground

#!/usr/bin/env bash
# Creates a fresh Laravel 11 + Breeze (Blade) app and copies this overlay on top of it.
# Usage:  bash install.sh my-project-name
set -euo pipefail

APP=${1:-avr-reservation}
OVERLAY="$(cd "$(dirname "$0")" && pwd)"

composer create-project laravel/laravel:^11.0 "$APP"
cd "$APP"
composer require laravel/breeze --dev
php artisan breeze:install blade --no-interaction

# Overlay replaces a few Breeze files (routes, layouts, nav, button, logo, Tailwind config, app.js/css).
cp -R "$OVERLAY"/{app,bootstrap,config,database,public,resources,routes,tests,tailwind.config.js} .

php artisan key:generate --force
echo
echo "Next: edit .env (DB_*, APP_TIMEZONE=Asia/Manila, SCHOOL_NAME), then run:"
echo "  php artisan migrate --seed && npm install && npm run dev && php artisan serve"

#!/bin/sh
set -eu
cd /var/www/html

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
if [ ! -f .env ]; then
  echo "No se encontró backend/.env. Ejecuta scripts/init.ps1 o scripts/init.sh antes de iniciar Compose." >&2
  exit 1
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

# Compose can pass an empty APP_KEY from backend/.env into the container.
# Export the generated file value so PHP-FPM and Artisan use the same key.
if [ -z "${APP_KEY:-}" ]; then
  APP_KEY="$(sed -n 's/^APP_KEY=//p' .env | tail -n 1)"
  if [ -z "$APP_KEY" ]; then
    echo "No se pudo cargar APP_KEY desde backend/.env." >&2
    exit 1
  fi
  export APP_KEY
fi

php artisan migrate --force
if [ "${APP_ENV:-local}" = "local" ]; then
  php artisan db:seed --force
fi
if [ ! -L public/storage ]; then
  php artisan storage:link
fi

exec php-fpm

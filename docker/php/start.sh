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

php artisan migrate --force
if [ "${APP_ENV:-local}" = "local" ]; then
  php artisan db:seed --force
fi
if [ ! -L public/storage ]; then
  php artisan storage:link
fi

exec php-fpm

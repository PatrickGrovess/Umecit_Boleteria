#!/bin/sh
set -eu
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
  cat > .env <<EOF
MYSQL_DATABASE=umecit_experience
MYSQL_USER=umecit_user
MYSQL_PASSWORD=$(openssl rand -hex 24)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 24)
ADMIN_EMAIL=admin@umecit.test
ADMIN_PASSWORD=$(openssl rand -hex 24)
EOF
fi

if [ ! -f backend/.env ]; then cp backend/.env.example backend/.env; fi
set -a
. ./.env
set +a
sed -i "s/^APP_NAME=.*/APP_NAME=\"UMECIT Experience\"/; s/^APP_ENV=.*/APP_ENV=local/; s/^APP_DEBUG=.*/APP_DEBUG=true/; s|^APP_URL=.*|APP_URL=http://localhost:8080|; s/^DB_CONNECTION=.*/DB_CONNECTION=mysql/; s/^DB_HOST=.*/DB_HOST=mysql/; s/^DB_PORT=.*/DB_PORT=3306/; s/^DB_DATABASE=.*/DB_DATABASE=$MYSQL_DATABASE/; s/^DB_USERNAME=.*/DB_USERNAME=$MYSQL_USER/; s/^DB_PASSWORD=.*/DB_PASSWORD=$MYSQL_PASSWORD/; s/^SESSION_DRIVER=.*/SESSION_DRIVER=file/; s/^SESSION_SAME_SITE=.*/SESSION_SAME_SITE=lax/; s/^SESSION_SECURE_COOKIE=.*/SESSION_SECURE_COOKIE=false/; s/^CACHE_STORE=.*/CACHE_STORE=file/; s/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/; s/^MAIL_MAILER=.*/MAIL_MAILER=log/; s/^FILESYSTEM_DISK=.*/FILESYSTEM_DISK=public/; s/^SANCTUM_STATEFUL_DOMAINS=.*/SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173/" backend/.env
printf '%s\n' 'Variables locales generadas. Las credenciales administrativas están en .env (no lo compartas ni lo subas a Git).'

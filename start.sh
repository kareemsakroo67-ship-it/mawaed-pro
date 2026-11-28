#!/bin/sh
set -e

# Demo bootstrapping: the app always boots with fresh, seeded demo data.
if [ ! -f .env ]; then
  printf 'APP_NAME="Mawaed Pro"\nAPP_ENV=production\nAPP_KEY=\nAPP_DEBUG=false\nAPP_URL=http://localhost\nDB_CONNECTION=sqlite\nSESSION_DRIVER=file\nSESSION_LIFETIME=120\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nLOG_CHANNEL=stderr\n' > .env
fi
php artisan key:generate --force
touch database/database.sqlite
php artisan migrate:fresh --seed --force

exec php artisan serve --host=0.0.0.0 --port "${PORT:-8000}"

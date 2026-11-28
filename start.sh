#!/bin/sh
set -e

# Demo bootstrapping: the app always boots with fresh, seeded demo data.
php artisan key:generate --force
touch database/database.sqlite
php artisan migrate:fresh --seed --force

exec php artisan serve --host=0.0.0.0 --port "${PORT:-8000}"

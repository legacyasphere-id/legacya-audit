#!/usr/bin/env sh
set -e

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  mkdir -p /var/www/html/database
  touch /var/www/html/database/database.sqlite
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force
fi

if [ "${CONTAINER_ROLE:-web}" = "worker" ]; then
  exec php artisan queue:work --tries=2 --timeout=45 --sleep=3
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"

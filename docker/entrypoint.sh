#!/bin/sh
set -e

mkdir -p /tmp/storage/framework/cache/data \
         /tmp/storage/framework/sessions \
         /tmp/storage/framework/views \
         /tmp/storage/logs \
         /tmp/storage/app/private

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/data/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
    fi
fi

php artisan migrate --force --no-interaction

if [ "${POS_SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class=DemoStoreSeeder --force --no-interaction
fi

exec "$@"

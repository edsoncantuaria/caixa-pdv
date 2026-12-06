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

# APP_KEY aleatoria na primeira subida, persistida no volume; nunca vai para o git
if [ -z "${APP_KEY:-}" ]; then
    KEY_FILE="${DEMO_KEY_FILE:-/data/app_key.txt}"
    if [ -f "$KEY_FILE" ]; then
        APP_KEY="$(cat "$KEY_FILE")"
    else
        APP_KEY="$(php artisan key:generate --show --no-interaction)"
        umask 077
        printf '%s\n' "$APP_KEY" > "$KEY_FILE"
    fi
    export APP_KEY
fi

SEEDER="${DEMO_SEEDER:-DemoStoreSeeder}"
php artisan migrate --force --no-interaction

if [ "${POS_SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --class="$SEEDER" --force --no-interaction
fi

# Reset periodico da demo: recria o SQLite com migrate:fresh + seed sem derrubar o container.
# DEMO_RESET_HOURS controla o intervalo (padrao 6h, aceita fracao p/ teste); 0 desliga o laco.
HOURS="${DEMO_RESET_HOURS:-6}"
case "$HOURS" in ''|*[!0-9.]*) HOURS=6 ;; esac
if awk -v h="$HOURS" 'BEGIN{exit !(h+0 > 0)}'; then
    (
        while true; do
            sleep "$(awk -v h="$HOURS" 'BEGIN{s=h*3600; printf "%d", (s<10 ? 10 : s)}')"
            echo "[demo-reset] $(date -u '+%Y-%m-%dT%H:%M:%SZ') recriando o banco de demonstracao"
            if php artisan migrate:fresh --seed --seeder="$SEEDER" --force --no-interaction; then
                echo "[demo-reset] banco recriado com o seed"
            else
                echo "[demo-reset] falhou; o banco segue com os dados atuais"
            fi
        done
    ) &
fi

exec "$@"

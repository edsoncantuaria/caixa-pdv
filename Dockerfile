# syntax=docker/dockerfile:1
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY design design
COPY scripts scripts
COPY resources resources
RUN npm run tokens && npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY app app
COPY bootstrap bootstrap
COPY config config
COPY database database
COPY routes routes
RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts

FROM php:8.4-cli-alpine
WORKDIR /app
RUN apk add --no-cache sqlite-libs \
    && mkdir -p /data /tmp/storage/framework/cache /tmp/storage/framework/sessions /tmp/storage/framework/views /tmp/storage/logs /tmp/bootstrap-cache \
    && chown -R www-data:www-data /data /tmp/storage /tmp/bootstrap-cache

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor vendor
COPY --from=assets --chown=www-data:www-data /app/public/build public/build
RUN chmod +x docker/entrypoint.sh \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_TIMEZONE=America/Sao_Paulo \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    LOG_CHANNEL=stderr \
    VIEW_COMPILED_PATH=/tmp/storage/framework/views \
    APP_STORAGE_PATH=/tmp/storage

USER www-data
EXPOSE 8000
VOLUME /data
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]

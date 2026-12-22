FROM php:8.3-cli-bookworm AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        sockets \
        zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json ./
COPY docker-dependencies.json ./composer.lock

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

FROM php:8.3-fpm-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        sockets \
        zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && php artisan storage:link --force \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache public

COPY docker/entrypoint.sh /usr/local/bin/tunnel-entrypoint
RUN chmod +x /usr/local/bin/tunnel-entrypoint

ENTRYPOINT ["tunnel-entrypoint"]
CMD ["php-fpm", "-F"]

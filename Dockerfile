FROM php:8.1-cli-bookworm AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libonig-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        curl \
        mbstring \
        pdo_mysql \
        sockets \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json ./

RUN php -r '$path = "composer.json"; $composer = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR); unset($composer["require-dev"]); file_put_contents($path, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);' \
    && composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

FROM php:8.1-fpm-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libonig-dev \
        libcurl4-openssl-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        mbstring \
        curl \
        pdo_mysql \
        sockets \
        xml \
        zip \
    && docker-php-ext-enable opcache \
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

#!/bin/sh
set -eu

# Keep Laravel's connection settings aligned with the MySQL container even when
# an older .env.docker file only contains MYSQL_* variables.
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DB_HOST="${DB_HOST:-db}"
export DB_PORT="${DB_PORT:-3306}"
export DB_DATABASE="${DB_DATABASE:-${MYSQL_DATABASE:-tunnelmikrotikbot}}"
export DB_USERNAME="${DB_USERNAME:-${MYSQL_USER:-tunnel}}"
export DB_PASSWORD="${DB_PASSWORD:-${MYSQL_PASSWORD:-change-me}}"

mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data \
        /var/www/html/storage \
        /var/www/html/bootstrap/cache \
        /var/www/html/public
fi

exec "$@"

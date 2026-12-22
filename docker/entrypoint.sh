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

key_file=/var/www/html/storage/app/.docker-app-key
if [ -z "${APP_KEY:-}" ]; then
    mkdir -p "$(dirname "$key_file")"

    if [ -s "$key_file" ]; then
        export APP_KEY="$(cat "$key_file")"
    else
        export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        printf '%s' "$APP_KEY" > "$key_file"
    fi
fi

mkdir -p \
    /var/www/html/storage/app \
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

if [ "${1:-}" = "php" ] && [ "${2:-}" = "artisan" ] && [ "${3:-}" = "migrate" ]; then
    attempt=1
    max_attempts=12

    while [ "$attempt" -le "$max_attempts" ]; do
        echo "Running Laravel migrations (attempt $attempt/$max_attempts)..."

        if "$@"; then
            echo "Laravel migrations completed."
            exit 0
        fi

        if [ "$attempt" -eq "$max_attempts" ]; then
            echo "Laravel migrations failed after $max_attempts attempts." >&2
            exit 1
        fi

        echo "Database is not ready yet; retrying in 5 seconds..." >&2
        attempt=$((attempt + 1))
        sleep 5
    done
fi

exec "$@"

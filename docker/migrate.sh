#!/bin/sh
set -eu

attempt=1
max_attempts=12

while [ "$attempt" -le "$max_attempts" ]; do
    echo "Running Laravel migrations (attempt $attempt/$max_attempts)..."

    if php artisan migrate --force -vvv; then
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

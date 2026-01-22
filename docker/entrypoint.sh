#!/bin/sh
set -e  # exit immediately on error

# 1. Ensure app key exists (don't regenerate if already set)
if [ -z "$(grep APP_KEY .env | cut -d '=' -f2)" ]; then
    echo "Generating app key..."
    php artisan key:generate --force
fi

# 2. Wait for PostgreSQL
echo "Waiting for PostgreSQL..."
until nc -z db 5432; do
  sleep 1
done


# 3. Wait for Redis
echo "Waiting for Redis..."
until nc -z redis 6379; do
  sleep 1
done

# 4. Start PHP-FPM (main process for this container)
exec php-fpm

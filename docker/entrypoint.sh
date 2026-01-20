#!/bin/sh

# 1. Install/Update composer dependencies
# --no-interaction prevents the script from hanging
composer install --no-interaction --optimize-autoloader

# 2. Handle the App Key
# Only generate if it's missing from the .env
if ! grep -q "APP_KEY=base64" .env || [ -z "$(grep APP_KEY .env | cut -d '=' -f2)" ]; then
    echo "Generating app key..."
    php artisan key:generate --force
fi

# 3. Wait for PostgreSQL to be ready
# This prevents the migration from failing if the DB is still booting
echo "Waiting for PostgreSQL..."
until nc -z db 5432; do
  sleep 1
done

echo "Waiting for Redis..."
until nc -z redis 6379; 
do sleep 1; 
done

# 4. Run Migrations
# --force is required to run migrations in "production" environments
php artisan migrate --force

# 5. Start PHP-FPM (the original container command)
exec php-fpm
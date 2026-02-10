#!/bin/sh
set -e

# Ensure the SQLite database exists
if [ ! -f /data/swipedecide.db ]; then
    touch /data/swipedecide.db
    chown www-data:www-data /data/swipedecide.db
fi

# Ensure .env exists
if [ ! -f /app/.env ]; then
    cp /app/.env.example /app/.env
    php artisan key:generate --force
fi

# Set correct ownership
chown -R www-data:www-data /data /app/storage /app/bootstrap/cache

# Run migrations
php artisan migrate --force

# Cache configuration for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"

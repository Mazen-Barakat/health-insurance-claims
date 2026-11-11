#!/bin/sh
# Prepares the Laravel application before PHP-FPM starts:
# environment file, dependencies, database readiness, migrations, and demo data.
set -e

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Dependencies are baked into the image; this only runs when the source is
# bind-mounted for development and the vendor directory is empty.
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

echo "Waiting for database at ${DB_HOST}:${DB_PORT}..."
until php -r '
    try {
        new PDO(
            sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE")),
            getenv("DB_USERNAME"),
            getenv("DB_PASSWORD")
        );
    } catch (Throwable $e) {
        exit(1);
    }
' 2>/dev/null; do
    sleep 2
done
echo "Database is ready."

# Migrations are incremental and the seeder is a no-op once data exists,
# so restarting the container never discards saved claims or decisions.
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction

# In production, cache configuration and routes for faster requests.
# Done at start-up because configuration depends on the container's environment.
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"

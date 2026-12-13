#!/usr/bin/env sh
set -eu

cd /var/www/html

PORT="${PORT:-10000}"

echo "Configuring Apache on 0.0.0.0:${PORT}..."
printf "Listen 0.0.0.0:%s\n" "${PORT}" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime writable directories exist (avoid slow recursive chown over 160+ upload images)
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Ensure public/storage symlink resolves to storage/app/public
rm -rf public/storage
php artisan storage:link --force || true

# Rebuild framework caches using live runtime environment variables
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
else
    echo "WARNING: APP_KEY is not set; skipping config/route/view cache." >&2
fi

chown www-data:www-data storage storage/app storage/app/public storage/logs bootstrap/cache
chown -R www-data:www-data storage/framework bootstrap/cache

# Run migrations and one-time seeding in background so Apache binds $PORT immediately
(
    if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
        echo "Running database migrations..."
        ATTEMPT=1
        until php artisan migrate --force; do
            if [ "$ATTEMPT" -ge 3 ]; then
                echo "ERROR: Database migrations failed after ${ATTEMPT} attempts. Check DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD." >&2
                exit 1
            fi
            ATTEMPT=$((ATTEMPT + 1))
            echo "Retrying database migrations in 3s (attempt ${ATTEMPT}/3)..." >&2
            sleep 3
        done
    fi

    if [ "${AUTO_SEED:-true}" = "true" ]; then
        USER_COUNT=$(php -r '
            require "vendor/autoload.php";
            $app = require "bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            try {
                echo App\Models\User::count();
            } catch (Throwable $e) {
                echo "-1";
            }
        ')

        if [ "$USER_COUNT" = "0" ]; then
            echo "Empty users table detected; running initial database seeder..."
            php artisan db:seed --force
            echo "Initial database seed completed."
        fi
    fi
) &

echo "Starting Apache..."
exec apache2-foreground

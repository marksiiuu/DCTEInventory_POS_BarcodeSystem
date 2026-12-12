#!/usr/bin/env sh
set -eu

cd /var/www/html

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT on all interfaces
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime writable directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Ensure public/storage symlink resolves to storage/app/public
rm -rf public/storage
php artisan storage:link --force || true

# Clear file caches so runtime env vars are always picked up before DB operations
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Run migrations on startup when enabled (with brief retry for remote DB wake-up latency)
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo "Running database migrations..."
    ATTEMPT=1
    until php artisan migrate --force; do
        if [ "$ATTEMPT" -ge 3 ]; then
            echo "ERROR: Database migrations failed after ${ATTEMPT} attempts." >&2
            exit 1
        fi
        ATTEMPT=$((ATTEMPT + 1))
        echo "Retrying database migrations in 2s (attempt ${ATTEMPT}/3)..." >&2
        sleep 2
    done
fi

# Seed roles, default Admin, and catalog once if no users exist yet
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
    fi
fi

# Cache framework artifacts using live runtime environment variables
if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
else
    echo "WARNING: APP_KEY is not set; skipping config/route/view cache." >&2
fi

exec apache2-foreground

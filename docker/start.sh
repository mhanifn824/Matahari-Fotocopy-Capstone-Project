#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# 1. Configure Apache to listen on Railway's dynamic PORT (default 8080)
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2. Ensure required runtime directories exist and are writable by www-data
#    (important when a Railway Volume is mounted on storage/app/private)
mkdir -p \
    storage/app/private/berkas_pelanggan \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/images/stok

chown -R www-data:www-data storage bootstrap/cache public/images/stok
chmod -R 775 storage bootstrap/cache public/images/stok

# 3. Cache configuration and Blade views safely
#    NOTE: Do NOT run `php artisan route:cache` because routes/web.php contains
#    a Closure route on GET /dashboard.
php artisan config:clear
php artisan config:cache
php artisan view:cache

# 4. Wait briefly for MySQL readiness (handles cold-start race), then migrate
MAX_TRIES=15
TRY=1
until php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::connection()->getPdo();
' >/dev/null 2>&1; do
    if [ "$TRY" -ge "$MAX_TRIES" ]; then
        echo "[start.sh] Database not reachable after ${MAX_TRIES} attempts; running migrate to surface error..."
        break
    fi
    echo "[start.sh] Waiting for MySQL connection (attempt ${TRY}/${MAX_TRIES})..."
    TRY=$((TRY + 1))
    sleep 2
done

php artisan migrate --force

# 5. Conditional, non-destructive seeding (only when users table is empty)
USER_COUNT="$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo (int) App\Models\User::count();
')"

if [ "$USER_COUNT" = "0" ]; then
    echo "[start.sh] Users table is empty (count=0). Running initial db:seed..."
    php artisan db:seed --force
else
    echo "[start.sh] Users table already populated (count=${USER_COUNT}). Skipping db:seed."
fi

# Ensure files created during startup (caches, compiled views, logs) are owned by www-data
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 6. Start Apache in foreground
exec apache2-foreground


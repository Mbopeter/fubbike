#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Bind Apache dynamically to Render's injected PORT (default 10000)
LISTEN_PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${LISTEN_PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/" /etc/apache2/sites-available/000-default.conf

# Normalize Render APP_KEY: Laravel requires a valid 32-byte base64-encoded key.
if [ -z "${APP_KEY:-}" ]; then
  export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]]; then
  export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Default APP_URL to Render's injected public URL when not explicitly set with scheme
if [ -z "${APP_URL:-}" ] || [[ "${APP_URL}" != http* ]]; then
  if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
  elif [ -n "${APP_URL:-}" ]; then
    export APP_URL="https://${APP_URL}"
  else
    export APP_URL="http://localhost:${LISTEN_PORT}"
  fi
fi

# Ensure writable storage/cache directories and public storage symlink
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force || true

# Run pending database migrations
php artisan migrate --force

# Bootstrap roles, permissions, shipping methods, and commercial settings cleanly
php artisan db:seed --class=ProductionSeeder --force

# Seed starter catalog categories/brands/products ONLY when empty if enabled
if [ "${SEED_INITIAL_CATALOG:-false}" = "true" ]; then
  PRODUCT_COUNT="$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo \App\Models\Product::query()->count();
  ')"
  if [ "${PRODUCT_COUNT}" = "0" ]; then
    php artisan db:seed --class=CatalogSeeder --force
  fi
fi

# Cache Laravel configuration, routes, and views for fast production responses
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground

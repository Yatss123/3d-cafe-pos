#!/bin/bash
set -e

# ------------------------------------------------------------------
# 3D Cafe POS — Render Docker entrypoint
#
# Runs on every container start / deployment.
# Safe to run repeatedly (Laravel migrations are idempotent).
# ------------------------------------------------------------------

cd /var/www/html

echo "[entrypoint] Ensuring storage/cache are writable..."
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for the database to be reachable before migrating.
# (Only blocks if DB_HOST is set; skips otherwise.)
if [ -n "${DB_HOST:-}" ]; then
  echo "[entrypoint] Waiting for database at ${DB_HOST}:${DB_PORT:-3306}..."
  DB_RETRIES=30
  until php -r "try { new PDO('mysql:host=${DB_HOST};port=${DB_PORT:-3306}', '${DB_USERNAME:-}', '${DB_PASSWORD:-}'); exit(0); } catch (Exception \$e) { exit(1); }"; do
    DB_RETRIES=$((DB_RETRIES - 1))
    if [ "$DB_RETRIES" -le 0 ]; then
      echo "[entrypoint] WARNING: Database not reachable after 30 attempts. Continuing anyway (migration will fail)."
      break
    fi
    sleep 2
  done
  echo "[entrypoint] Database is reachable."
fi

# Ensure the APP_KEY is set BEFORE caching config (so the cached key is valid).
# If not set, generate one and persist to a .env file.
# (In production you should set APP_KEY in Render's env vars instead.)
if [ -z "${APP_KEY:-}" ]; then
  echo "[entrypoint] WARNING: APP_KEY is not set. Generating a temporary key..."
  [ -f .env ] || touch .env
  php artisan key:generate --force
fi

# Run migrations (--force allows running in production).
echo "[entrypoint] Running migrations..."
php artisan migrate --force --no-interaction

# Optimize config, routes, and views for production.
# (Only when APP_ENV is production, as config:cache breaks local dev.)
if [ "${APP_ENV:-production}" = "production" ]; then
  echo "[entrypoint] Caching config/routes/views..."
  php artisan config:cache --no-interaction
  php artisan route:cache --no-interaction
  php artisan view:cache --no-interaction
fi

# Render injects $PORT and expects the container to listen on it.
# Apache listens on 80 by default, so we override it here.
PORT="${PORT:-80}"
echo "[entrypoint] Configuring Apache to listen on port ${PORT}..."
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf 2>/dev/null || true
sed -i "s/VirtualHost \*:80/VirtualHost *:${PORT}/" /etc/apache2/sites-available/000-default.conf 2>/dev/null || true

echo "[entrypoint] Starting Apache on port ${PORT}..."
exec "$@"

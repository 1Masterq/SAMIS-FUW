#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# SAMIS — Railway Entrypoint
#
# This script prepares the Laravel application for serving. It intentionally
# does NOT run database migrations, does NOT generate an application key, and
# does NOT modify any production data. Those operations must be performed
# manually via Railway's console or as separate deployment jobs.
# =============================================================================

echo "==> [entrypoint] Caching Laravel configuration for production..."
php artisan config:cache --no-interaction || true

echo "==> [entrypoint] Caching routes..."
php artisan route:cache --no-interaction || true

echo "==> [entrypoint] Caching views..."
php artisan view:cache --no-interaction || true

echo "==> [entrypoint] Ensuring storage link exists..."
php artisan storage:link --no-interaction || true

echo "==> [entrypoint] Fixing storage and cache permissions..."
chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

echo "==> [entrypoint] Starting supervisor (nginx + php-fpm)..."
exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
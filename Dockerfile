# =============================================================================
# SAMIS — Production Dockerfile for Railway
# Multi-stage build: Composer → Node/Vite → PHP-FPM + Nginx runtime
# =============================================================================

# -----------------------------------------------------------------------------
# STAGE 1: Composer dependencies
# -----------------------------------------------------------------------------
FROM composer:2.8 AS composer-stage

WORKDIR /app

# Copy only composer manifest files first for optimal layer caching
COPY composer.json composer.lock ./

# Install production PHP dependencies only.
# --no-dev: exclude dev/testing packages
# --optimize-autoloader: generate class map for faster autoloading in production
# --no-interaction: never prompt for input in CI/CD
# --prefer-dist: download dist packages (faster, smaller)
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist

# -----------------------------------------------------------------------------
# STAGE 2: Node.js + Vite frontend build
# -----------------------------------------------------------------------------
FROM node:20-alpine AS node-stage

WORKDIR /app

# Copy Node manifest files for layer caching
COPY package.json package-lock.json ./

# Install production Node dependencies only.
# --omit=dev: skip devDependencies (vite, etc. are needed for build, so we keep them)
# NOTE: vite and laravel-vite-plugin are in devDependencies but required for build.
# We install everything here, then prune dev deps after build if needed.
RUN npm ci

# Copy frontend source and config
COPY resources/ ./resources/
COPY vite.config.js ./

# Build Vite assets into public/build
RUN npm run build

# -----------------------------------------------------------------------------
# STAGE 3: Runtime application image
# -----------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS app-stage

# Install system packages and PHP extensions required by Laravel
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    oniguruma-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
    && docker-php-ext-enable \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd

# Install Composer binary (reusable across stages)
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application source code (excluding dev/tools via .dockerignore)
COPY . .

# Install optimized autoloader on the runtime image too (ensures class map is present)
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist

# Copy built frontend assets from Node stage
COPY --from=node-stage /app/public/build ./public/build

# Set correct ownership and permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache \
    && mkdir -p /var/log/supervisor

# -----------------------------------------------------------------------------
# Configuration files
# -----------------------------------------------------------------------------
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Expose the port Railway expects
EXPOSE 8000

# Start supervisor which manages nginx + php-fpm
ENTRYPOINT ["/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

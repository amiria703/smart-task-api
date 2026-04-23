# ── Stage 1: PHP dependencies ─────────────────────────────────────────────────
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ── Stage 2: Runtime image ────────────────────────────────────────────────────
FROM php:8.3-cli-alpine

# Install system dependencies
RUN apk add --no-cache \
    linux-headers \
    $PHPIZE_DEPS \
    libpq-dev \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-install pdo_mysql opcache \
    && apk del $PHPIZE_DEPS

# PHP config for production
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /app

# Copy vendor from build stage
COPY --from=vendor /app/vendor ./vendor

# Copy application code
COPY . .

# Cache config, routes, events for production boot speed
RUN php artisan config:cache \
    && php artisan route:cache \
    && php artisan event:cache

EXPOSE 8000

# Default: standard PHP dev server (override in docker-compose for Octane)
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

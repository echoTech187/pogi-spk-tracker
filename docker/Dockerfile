# syntax=docker/dockerfile:1.7
ARG PHP_BASE=php:8.3-fpm-bookworm
ARG NGINX_BASE=nginx:1.27-alpine

FROM composer:2 AS composer-bin

# Compile PHP extensions separately so build tools and headers never enter runtime.
FROM ${PHP_BASE} AS php-ext-builder

RUN apt-get update && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        ca-certificates \
        curl \
        libicu-dev \
        libonig-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath exif gd intl mbstring opcache pcntl pdo_mysql pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# Install production PHP dependencies in a cached stage.
FROM php-ext-builder AS vendor
WORKDIR /var/www/html
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY pogi-backend/composer.json pogi-backend/composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY pogi-backend/ ./
RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi

# Minimal PHP-FPM / CLI runtime shared by the web app, queue and scheduler.
FROM ${PHP_BASE} AS app

LABEL org.opencontainers.image.title="POGI SKP Tracker (App)" \
      org.opencontainers.image.description="Laravel 12 PHP-FPM runtime, Queue Worker & Scheduler for POGI SKP Tracker"

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        libicu72 \
        libonig5 \
        libpng16-16 \
        libjpeg62-turbo \
        libfreetype6 \
        libpq5 \
        libxml2 \
        libzip4 \
    && rm -rf /var/lib/apt/lists/*

COPY --from=php-ext-builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=php-ext-builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/99-pogi.ini
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=vendor /var/www/html/bootstrap/cache/packages.php ./bootstrap/cache/packages.php
COPY pogi-backend/ ./

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/bootstrap-db.php /usr/local/bin/bootstrap-db.php
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown root:root /usr/local/bin/docker-entrypoint.sh /usr/local/bin/bootstrap-db.php \
    && chmod 0555 /usr/local/bin/docker-entrypoint.sh /usr/local/bin/bootstrap-db.php

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["php-fpm"]

# Nginx remains a separate target; PHP application code is not copied into it.
FROM ${NGINX_BASE} AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
EXPOSE 80

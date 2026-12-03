# ============================================================
# Production PHP 8.2 + Apache image for 3D Cafe POS
# ============================================================
FROM php:8.2-apache

LABEL maintainer="3D Cafe POS"
LABEL description="3D Cafe POS — Laravel 10 on PHP 8.2 + Apache"

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

# Install system dependencies + PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
        zip \
        unzip \
        ca-certificates \
        git \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        gd \
        intl \
        zip \
        bcmath \
        opcache \
        curl \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set Apache document root
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# PHP production config
RUN echo 'opcache.memory_consumption=128' > /usr/local/etc/php/conf.d/production.ini \
    && echo 'opcache.interned_strings_buffer=8' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'opcache.max_accelerated_files=10000' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'opcache.revalidate_freq=2' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'opcache.validate_timestamps=0' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'display_errors=Off' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'log_errors=On' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'error_log=/dev/stderr' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'memory_limit=256M' >> /usr/local/etc/php/conf.d/production.ini

WORKDIR /var/www/html

# Copy composer files and install dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --prefer-dist \
    && composer clear-cache

# Copy the rest of the application
COPY . .

# Writable directories
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Entrypoint script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint
RUN chmod +x /usr/local/bin/docker-entrypoint

EXPOSE 80

ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]

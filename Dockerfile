# Use a pre-built PHP 8.2 + Apache image with common extensions
FROM serversideup/php:8.2-apache

LABEL maintainer="3D Cafe POS"
LABEL description="3D Cafe POS — Laravel 10 on PHP 8.2 + Apache"

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# Set Apache document root
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite headers

# PHP production config
RUN echo 'memory_limit=256M' > /usr/local/etc/php/conf.d/production.ini \
    && echo 'display_errors=Off' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'log_errors=On' >> /usr/local/etc/php/conf.d/production.ini \
    && echo 'error_log=/dev/stderr' >> /usr/local/etc/php/conf.d/production.ini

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

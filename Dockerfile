FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY src ./src
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative


FROM php:8.3-apache

# pcntl lets bin/polling.php stop cleanly on Ctrl+C / docker stop
RUN docker-php-ext-install pcntl \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/apache.conf /etc/apache2/conf-enabled/bot.conf

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY src ./src
COPY public ./public
COPY bin ./bin

RUN mkdir -p logs && chown www-data:www-data logs

ENV LOG_TO_STDERR=1

HEALTHCHECK --interval=30s --timeout=3s CMD curl -fs http://localhost/ || exit 1

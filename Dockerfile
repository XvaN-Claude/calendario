FROM composer:2 AS pacotes
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

FROM php:8.4-apache
# Sem EXPOSE: o Dokku publica as portas 80 e 443 e encaminha para a PORT
ENV APP_ENV=prod APP_DEBUG=0 PORT=5000
WORKDIR /app
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql && rm -rf /var/lib/apt/lists/*
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=pacotes /app /app
RUN php bin/console cache:clear && chown -R www-data:www-data var

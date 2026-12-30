FROM composer:2 AS pacotes
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

FROM php:8.5.14-apache AS servidor
# Sem EXPOSE: o Dokku publica as portas 80 e 443 e encaminha para a PORT
ENV PORT=5000
WORKDIR /app
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_pgsql gd && rm -rf /var/lib/apt/lists/*
# variables_order com E: a configuração do Dokku vale mais do que o arquivo .env
RUN a2enmod headers && echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'variables_order=EGPCS\nupload_max_filesize=12M\npost_max_size=13M\nmemory_limit=256M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/calendario.ini"

# Só para o computador de quem desenvolve e para os testes; ver compose.yaml
FROM servidor AS local
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/* \
    && git config --system --add safe.directory '*'
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
ENV COMPOSER_ALLOW_SUPERUSER=1

# O que vai para o ar: precisa ser a última parte do arquivo
FROM servidor
ENV APP_ENV=prod APP_DEBUG=0
COPY --from=pacotes /app /app
RUN php bin/console cache:clear && chown -R www-data:www-data var

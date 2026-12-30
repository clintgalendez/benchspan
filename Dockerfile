FROM node:26-alpine AS client
WORKDIR /source
COPY package*.json ./
RUN npm ci
COPY frontend frontend
COPY database/workshop.json database/workshop.json
COPY tsconfig.json ./
RUN npm run build

FROM composer:2 AS dependencies
WORKDIR /source
COPY composer.* ./
RUN composer install --prefer-dist --no-dev --no-interaction --no-scripts --no-autoloader
COPY app app
COPY database database
RUN composer dump-autoload --classmap-authoritative --no-dev --no-scripts

FROM php:8.6-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j2 pdo_mysql mbstring \
    && apt-get clean && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/;s|/var/www/html|/var/www/html/public|' /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY --from=dependencies /source/ ./
COPY artisan ./
COPY bootstrap bootstrap
COPY config config
COPY public public
COPY routes routes
COPY storage storage
COPY --from=client /source/public/ui public/ui
RUN chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 8080

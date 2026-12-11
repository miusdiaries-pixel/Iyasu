# Imagen de desarrollo de Iyasu: PHP 8.4 con las extensiones que necesita Laravel.
FROM php:8.4-fpm-alpine

RUN apk add --no-cache git unzip libzip-dev icu-dev postgresql-dev \
        libpng-dev libjpeg-turbo-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql zip intl bcmath gd opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/iyasu.ini /usr/local/etc/php/conf.d/zz-iyasu.ini

ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html

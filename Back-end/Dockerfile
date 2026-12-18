FROM php:8.3.14-fpm-alpine

RUN apk add --no-cache bash icu-dev libzip-dev libsodium-dev git unzip openssl

RUN docker-php-ext-install -j$(nproc) intl pdo_mysql opcache sodium zip

COPY --from=composer:2.8.4 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-dev

COPY . .

EXPOSE 9000
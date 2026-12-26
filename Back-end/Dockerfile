FROM php:8.3.14-fpm-alpine

RUN apk add --no-cache bash icu-dev libzip-dev libsodium-dev git unzip openssl

RUN docker-php-ext-install -j$(nproc) intl pdo_mysql opcache sodium zip

COPY --from=composer:2.8.4 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock symfony.lock ./
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-interaction --prefer-dist --no-scripts \
    && composer dump-autoload --no-interaction --no-scripts \
    && mv vendor /seed-vendor

COPY . .

# OPcache en dev : cache en mémoire, recharge immédiate des fichiers modifiés
RUN printf 'opcache.enable=1\nopcache.enable_cli=1\nopcache.memory_consumption=256\nopcache.max_accelerated_files=20000\nopcache.validate_timestamps=1\nopcache.revalidate_freq=0\n' > /usr/local/etc/php/conf.d/opcache-dev.ini

EXPOSE 9000

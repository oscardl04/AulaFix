# syntax=docker/dockerfile:1
FROM composer:2 AS composer

FROM php:8.5-apache-bookworm AS base

WORKDIR /var/www/html

RUN docker-php-ext-install -j"$(nproc)" pdo_mysql \
    && a2enmod rewrite \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && mkdir -p bootstrap/cache storage/app/private storage/app/public \
        storage/framework/cache/data storage/framework/sessions \
        storage/framework/testing storage/framework/views storage/logs

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

FROM base AS dependencies

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_CACHE_DIR=/tmp/composer-cache
COPY composer.json composer.lock ./

FROM dependencies AS test

ENV APP_NAME=AulaFix APP_ENV=testing APP_LOCALE=gl

RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-interaction --prefer-dist --no-progress --no-autoloader --no-scripts

COPY . .
# PHPUnit reports the missing dotenv file even though test settings are injected.
RUN touch .env.testing \
    && composer dump-autoload --no-interaction \
    && composer check-platform-reqs

CMD ["sh", "-c", "APP_KEY=$(php artisan key:generate --show) && export APP_KEY && exec php artisan test --fail-on-warning"]

FROM dependencies AS build

RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-interaction --prefer-dist --no-progress --no-dev --no-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --no-interaction --no-dev --optimize \
    && composer check-platform-reqs --no-dev \
    && rm -rf docker tests phpunit.xml

FROM base AS app

COPY --from=build /var/www/html/ /var/www/html/
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/aulafix-entrypoint
RUN chown -R www-data:www-data bootstrap/cache storage

ENTRYPOINT ["aulafix-entrypoint"]
CMD ["apache2-foreground"]

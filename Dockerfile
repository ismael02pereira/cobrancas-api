FROM php:8.4-cli-alpine

RUN apk add --no-cache libpq icu-libs \
    && apk add --no-cache --virtual .build postgresql-dev icu-dev \
    && docker-php-ext-install pdo_pgsql intl pcntl \
    && apk del .build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app

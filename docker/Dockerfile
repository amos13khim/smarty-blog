ARG PHP_VERSION=8.4

FROM node:24-alpine AS styles

WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-fund --no-audit

COPY assets/scss/ assets/scss/
RUN npm run build:css

FROM php:${PHP_VERSION}-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress

COPY public/ public/
COPY bin/ bin/
COPY database/demo.php database/demo.php
COPY src/ src/
COPY tests/ tests/
COPY templates/ templates/
COPY phpstan.neon .php-cs-fixer.dist.php phpunit.xml ./
COPY --from=styles /build/public/blog.css public/blog.css
COPY --from=styles /build/node_modules/@fontsource-variable/onest/files/onest-latin-wght-normal.woff2 public/fonts/
COPY --from=styles /build/node_modules/@fontsource-variable/onest/files/onest-cyrillic-wght-normal.woff2 public/fonts/
COPY --from=styles /build/node_modules/@fontsource-variable/onest/LICENSE public/fonts/onest-license.txt
RUN install -d -o www-data -g www-data var/smarty

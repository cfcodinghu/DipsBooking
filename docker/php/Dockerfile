# Local development image only. Production needs no Docker (see README).
FROM php:8.3-fpm-bookworm

# Extensions required by composer.json, plus calendar (cal_days_in_month() in the
# availability calculators; composer.json does not list it) and pcntl/posix for
# scripts/test-isolated.php.
# pdo, curl, fileinfo, mbstring, openssl, sodium and posix are built into the base image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip default-mysql-client \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" calendar gd zip pdo_mysql pcntl opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer for dependency work; Docker CLI so `make test` can start the
# disposable MySQL container that scripts/test-isolated.php requires.
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
COPY --from=docker:27-cli /usr/local/bin/docker /usr/local/bin/docker

COPY php.ini /usr/local/etc/php/conf.d/zz-dipsbooking.ini

WORKDIR /var/www/html

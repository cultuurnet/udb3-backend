# --------------------------------------------------
# Base: PHP-FPM, the extensions and settings the uitdatabank-web nodes get from
# profiles::php, and PrinceXML
# --------------------------------------------------
FROM php:8.3-fpm-trixie AS base

ARG TARGETARCH
ARG PRINCE_VERSION=16.2-1

RUN apt-get update && apt-get install -y --no-install-recommends \
        netcat-openbsd \
        # php-resque runs ps to prune dead workers when one starts
        procps \
        libfreetype-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libtidy-dev \
        libwebp-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mysqli \
        opcache \
        pcntl \
        pdo_mysql \
        sockets \
        tidy \
        zip \
    && pecl install redis-6.2.0 \
    && docker-php-ext-enable redis \
    # Prince's .deb has to match the Debian release of the base image (trixie = 13)
    # princexml.com is sometimes slow enough to time out a build
    && curl -fsSL --retry 3 --retry-delay 5 -o /tmp/prince.deb "https://www.princexml.com/download/prince_${PRINCE_VERSION}_debian13_${TARGETARCH}.deb" \
    && apt-get install -y --no-install-recommends /tmp/prince.deb \
    && rm -rf /tmp/pear /tmp/prince.deb /var/lib/apt/lists/*

# The nodes run Ubuntu's php.ini, which is php.ini-production, plus the
# profiles::php settings and the per-node Hiera ones. Ubuntu's CLI php.ini sets
# memory_limit = -1, which the workers and cron jobs rely on, so that is the
# default here and php-fpm gets php.ini-production's 128M back through its pool.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo 'memory_limit = -1'; \
        echo 'upload_max_filesize = 22M'; \
        echo 'post_max_size = 24M'; \
        echo 'session.upload_progress.enabled = Off'; \
        echo 'openssl.cafile = /etc/ssl/certs/ca-certificates.crt'; \
    } > "$PHP_INI_DIR/conf.d/zz-publiq.ini" \
    && { \
        echo '[www]'; \
        echo 'php_admin_value[memory_limit] = 128M'; \
    } > /usr/local/etc/php-fpm.d/memory-limit.conf

EXPOSE 9000

# --------------------------------------------------
# Builder: install the composer packages
# --------------------------------------------------
FROM base AS builder

COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-autoloader \
        --no-interaction \
        --prefer-dist

COPY . .

# cache/ and session/ are created by the deb build as well
RUN mkdir -p cache session log web/downloads web/uploads \
    && composer dump-autoload --no-dev --optimize

# --------------------------------------------------
# Dev: base + composer and Xdebug, used by docker-compose.yml. The source is
# bind-mounted there, so nothing is copied in. Xdebug stays off unless
# XDEBUG_MODE is set.
# --------------------------------------------------
FROM base AS dev

COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && pecl install xdebug-3.3.2 \
    && docker-php-ext-enable xdebug \
    && { \
        echo 'xdebug.client_host = host.docker.internal'; \
        echo 'xdebug.start_with_request = trigger'; \
        echo 'xdebug.output_dir = /profile'; \
    } >> "$PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini"

ENV XDEBUG_MODE=off

WORKDIR /var/www/html

# --------------------------------------------------
# Runner: base + built app, no composer. The last stage, so a plain
# `docker build .` (as in the Jenkinsfile) builds this one
# --------------------------------------------------
FROM base

WORKDIR /var/www/html

COPY --from=builder --chown=www-data:www-data /var/www/html .

USER www-data

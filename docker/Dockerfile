# Development image for the SDK: PHP CLI + Composer + pcov (coverage) + git/unzip.
# Not meant for production, the SDK is a library and has no runtime image.
# Built by compose.yaml once per supported PHP version (build arg PHP_VERSION).
ARG PHP_VERSION=8.1

FROM composer:2 AS composer

# pinned Debian release, a plain -cli tag cached locally may be an old (EOL) Debian
FROM php:${PHP_VERSION}-cli-trixie

# install-php-extensions picks an extension version compatible with the PHP version
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pcov zip \
    && echo 'pcov.enabled=${PCOV_ENABLED}' > /usr/local/etc/php/conf.d/zz-pcov.ini \
    && echo 'memory_limit=1G' > /usr/local/etc/php/conf.d/zz-dev.ini

# Run as the host user so files created in the mounted project (vendor/, bin/,
# build/, caches) are not owned by root. Pass UID/GID when they are not 1000.
ARG UID=1000
ARG GID=1000
RUN (getent group "${GID}" || groupadd --gid "${GID}" dev) \
    && useradd --uid "${UID}" --gid "${GID}" --create-home --shell /bin/bash dev \
    && mkdir -p /home/dev/.composer/cache \
    && chown -R "${UID}:${GID}" /home/dev/.composer \
    && git config --system --add safe.directory /app

USER dev
# pcov slows PHPStan and PHP-CS-Fixer down, so it is off unless PCOV_ENABLED=1
ENV COMPOSER_HOME=/home/dev/.composer \
    PCOV_ENABLED=0
WORKDIR /app

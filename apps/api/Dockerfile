FROM dunglas/frankenphp:1.14.1-php8.5.13 AS base

RUN install-php-extensions pdo_pgsql intl zip

COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer

# Plain HTTP above port 1024 and writable folders, so the server runs as any user.
ENV SERVER_NAME=:8080 \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data \
    COMPOSER_HOME=/tmp/composer

# A user at the developer's uid and gid, so tools find a name and a home folder.
ARG UID=1000
ARG GID=1000
RUN getent group "$GID" || groupadd -g "$GID" app; \
    getent passwd "$UID" || useradd -m -u "$UID" -g "$GID" app

WORKDIR /app

FROM base AS release

ENV APP_ENV=prod \
    APP_DEBUG=0

COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && chown -R www-data:www-data var

USER www-data

# Last, so the development stack, which builds no target, keeps the bare image.
FROM base AS dev

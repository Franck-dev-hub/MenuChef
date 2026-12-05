FROM dunglas/frankenphp:1.14.1-php8.5.13

RUN install-php-extensions pdo_pgsql intl zip

COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer

# Plain HTTP above port 1024 and writable folders, so the server runs as any user.
ENV SERVER_NAME=:8080 \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data \
    COMPOSER_HOME=/tmp/composer

WORKDIR /app

# check=skip=InvalidDefaultArgInFrom
# Versions come from .env only: a missing one fails the build.
ARG PHP_VERSION
ARG FRANKENPHP_VERSION
ARG COMPOSER_VERSION
ARG NODEJS_VERSION
ARG PHP_EXTENSION_INSTALLER_VERSION
ARG CASTOR_VERSION
ARG PNPM_VERSION
ARG PHP_EXTENSIONS="intl opcache apcu pdo_mysql sodium"
ARG USER=app
ARG USER_ID=1000
ARG GROUP_ID=1000

FROM composer/composer:${COMPOSER_VERSION} AS composer

FROM mlocati/php-extension-installer:${PHP_EXTENSION_INSTALLER_VERSION} AS php_extension_installer

FROM node:${NODEJS_VERSION}-slim AS node

FROM scratch AS castor

ARG CASTOR_VERSION

ADD https://github.com/jolicode/castor/releases/download/v${CASTOR_VERSION}/castor.linux-amd64.phar /castor

# Mail clients show no SVG: the account mails join this PNG of the light logo.
# The dark one holds a color-mix() the converter cannot read.
FROM php:${PHP_VERSION}-cli AS mail_logo

# hadolint ignore=DL3008
RUN apt-get update \
    && apt-get install -y --no-install-recommends librsvg2-bin \
    && rm -rf /var/lib/apt/lists/*

COPY apps/frontend/public/logo-light.svg /logo.svg
RUN rsvg-convert --width 56 --height 56 --keep-aspect-ratio --output /logo.png /logo.svg

# FrankenPHP base (web server with embedded Caddy for the Symfony/API Platform app)
FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION} AS frankenphp_base

ARG PHP_EXTENSIONS
ARG USER
ARG USER_ID
ARG GROUP_ID

RUN install-php-extensions ${PHP_EXTENSIONS}

RUN addgroup --gid ${GROUP_ID} ${USER} \
    && adduser --system --uid $USER_ID --home /home/$USER --shell /bin/bash $USER \
    && usermod -g $USER $USER

COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY --link docker/php/php.ini $PHP_INI_DIR/conf.d/default.ini

# The non-root user owns the Caddy folders of the embedded server.
RUN chown -R ${USER_ID}:${GROUP_ID} /data/caddy /config/caddy

HEALTHCHECK --start-period=15s CMD curl -f http://localhost:2019/metrics || exit 1

# PHP CLI base (CI, release builder)
FROM php:${PHP_VERSION}-cli AS php_base

ARG PHP_EXTENSIONS
ARG USER
ARG USER_ID
ARG GROUP_ID

COPY --from=php_extension_installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions ${PHP_EXTENSIONS}

RUN addgroup --gid ${GROUP_ID} ${USER} \
    && adduser --system --uid $USER_ID --home /home/$USER --shell /bin/bash $USER \
    && usermod -g $USER $USER

COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY --link docker/php/php.ini $PHP_INI_DIR/conf.d/default.ini

# Dev image: FrankenPHP + xdebug + node (frontend assets tooling)
FROM frankenphp_base AS frankenphp_dev

ARG PNPM_VERSION
ARG USER
ARG USER_ID
ARG GROUP_ID

ENV APP_ENV=dev
ENV APP_DEBUG=1
ENV COMPOSER_HOME=/home/${USER}/.composer

COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
COPY --from=node /usr/local/bin /usr/local/bin

RUN <<-EOF
    apt-get update
    apt-get install -y --no-install-recommends git unzip dnsutils
    rm -rf /var/lib/apt/lists/*
    install-php-extensions xdebug pcov
EOF

COPY --link docker/php/pcov.ini $PHP_INI_DIR/conf.d/pcov.ini

# Node 25+ ships no corepack.
RUN rm -rf /usr/local/bin/yarn /usr/local/bin/yarnpkg && npm install -g pnpm@${PNPM_VERSION}

RUN mkdir -p /home/${USER}/.composer && chown ${USER_ID}:${GROUP_ID} /home/${USER}/.composer

RUN echo 'alias ll="ls -alFh"' >> /home/${USER}/.bashrc \
    && echo 'alias sf="bin/console"' >> /home/${USER}/.bashrc

COPY --link docker/php/php.dev.ini $PHP_INI_DIR/conf.d/dev.ini
COPY --link --from=mail_logo /logo.png /usr/local/share/mail/logo.png

USER ${USER}
WORKDIR /home/${USER}/sources/api

# CI image: PHP CLI + pcov for PHPUnit coverage
FROM php_base AS php_ci

ARG USER
ARG USER_ID
ARG GROUP_ID

# hadolint ignore=DL3008
RUN <<-EOF
    apt-get update
    apt-get install -y --no-install-recommends git unzip
    rm -rf /var/lib/apt/lists/*
    install-php-extensions pcov
EOF

COPY --link docker/php/pcov.ini $PHP_INI_DIR/conf.d/pcov.ini
COPY --from=castor --chmod=755 /castor /usr/local/bin/castor

RUN mkdir -p /home/${USER}/.composer && chown ${USER_ID}:${GROUP_ID} /home/${USER}/.composer

USER ${USER}
WORKDIR /home/${USER}/sources/api

# App builder: installs Composer deps (no-dev)
FROM php_base AS app_builder

ARG USER
ARG USER_ID
ARG GROUP_ID
ARG RELEASE_APP_ENV=prod

ENV APP_ENV=$RELEASE_APP_ENV
ENV APP_DEBUG=0

# hadolint ignore=DL3008
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

USER ${USER}
WORKDIR /home/${USER}/sources/api

# Lock files first: the dependency layer stays cached while they do not change.
COPY apps/api/composer.json apps/api/composer.lock* ./
RUN composer install --no-ansi --no-progress --no-interaction --no-scripts --no-dev --no-autoloader

# Root-owned by default, then assets:install cannot create public/bundles.
COPY --chown=${USER_ID}:${GROUP_ID} apps/api ./

RUN <<-EOF
    set -eux
    composer check-platform-reqs
    composer dump-autoload --optimize --apcu --no-interaction --no-dev
EOF

RUN composer run-script --no-interaction post-install-cmd

# Twig comes with an option: without it the folder is missing, and the copy below would fail.
RUN mkdir -p templates

RUN find vendor -type d -name ".git" -exec rm -rf {} + 2>/dev/null || true \
    && find vendor -type f \( -name "*.md" -o -name "CHANGELOG*" -o -name "README*" -o -name ".gitignore" -o -name ".gitattributes" -o -name "phpunit.xml*" -o -name "phpstan*" -o -name ".php-cs-fixer*" \) -delete 2>/dev/null || true

# App sources: cherry-pick only runtime files from the builder
FROM scratch AS app_sources

ARG USER
ARG USER_ID
ARG GROUP_ID

COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/bin /sources/bin
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/config /sources/config
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/public /sources/public
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/src /sources/src
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/templates /sources/templates
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/vendor /sources/vendor
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/composer.json /sources/composer.json
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/composer.lock /sources/composer.lock
COPY --from=app_builder --chown=${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/.env /sources/.env

COPY --chmod=755 docker/share/docker-entrypoint-share.sh /share/docker-entrypoint-share.sh

# FrankenPHP release image (api)
FROM frankenphp_base AS frankenphp_release

ARG USER
ARG USER_ID
ARG GROUP_ID
ARG RELEASE_VERSION

ENV APP_ENV=prod
ENV APP_DEBUG=0
ENV CONTAINER_USER=${USER}
ENV CADDY_GLOBAL_LOG_LEVEL=warn
ENV CADDY_SERVER_LOG_LEVEL=warn
ENV CADDY_ROOT_FOLDER=/home/${USER}/sources/api/public

LABEL org.opencontainers.image.title="menuchef api"
LABEL org.opencontainers.image.version=${RELEASE_VERSION}

COPY --from=app_sources --chown=${USER_ID}:${GROUP_ID} /sources /home/${USER}/sources/api
COPY --from=app_sources /share/docker-entrypoint-share.sh /usr/local/lib/docker-entrypoint-share.sh

# Pre-chown var/ for the api_state volume, dev/CI use the `user:` override instead.
RUN mkdir -p /home/${USER}/sources/api/var/cache /home/${USER}/sources/api/var/log /home/${USER}/sources/api/var/state \
    && chown -R ${USER_ID}:${GROUP_ID} /home/${USER}/sources/api/var

COPY --link docker/php/php.prod.ini $PHP_INI_DIR/conf.d/prod.ini
COPY --link --from=mail_logo /logo.png /usr/local/share/mail/logo.png
RUN sed -i "s/__USER__/${USER}/" "$PHP_INI_DIR/conf.d/prod.ini"
COPY --link docker/caddy/api.Caddyfile /etc/frankenphp/Caddyfile
COPY --link --chmod=755 docker/frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

RUN find / -perm /6000 -type f -exec chmod a-s {} + 2>/dev/null || true

WORKDIR /home/${USER}/sources/api

USER ${USER}

RUN <<-EOF
    set -eux
    php bin/console cache:warmup
    php bin/console lint:container
EOF

ENTRYPOINT ["docker-entrypoint"]

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

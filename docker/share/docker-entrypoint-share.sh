#!/bin/sh
set -eu

# Shared entrypoint logic sourced by app entrypoints.
# Generates the app .env from injected environment variables (12-factor style),
# then waits for the database.

APP_DIR="${APP_DIR:-/home/${CONTAINER_USER}/sources/api}"
ENV_FILE="${APP_DIR}/.env"

if [ -f "${ENV_FILE}" ] && [ -n "${APP_DEBUG:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    # .env already present and required vars are provided: nothing to do.
    :
elif [ -n "${DATABASE_URL:-}" ]; then
    : > "${ENV_FILE}"
    [ -n "${APP_ENV:-}" ] && echo "APP_ENV=${APP_ENV}" >> "${ENV_FILE}"
    [ -n "${APP_SECRET:-}" ] && echo "APP_SECRET=${APP_SECRET}" >> "${ENV_FILE}"
    echo "DATABASE_URL=${DATABASE_URL}" >> "${ENV_FILE}"
fi

if [ -n "${DATABASE_URL:-}" ] && command -v php >/dev/null 2>&1; then
    echo "Waiting for the database..."
    HOST=$(printf '%s' "$DATABASE_URL" | sed -E 's|.*@([^:/]+):.*|\1|')
    PORT=$(printf '%s' "$DATABASE_URL" | sed -E 's|.*@[^:/]+:([0-9]+).*|\1|')
    PORT="${PORT:-5432}"
    for i in $(seq 1 60); do
        if php -r "\$c=@fsockopen('$HOST', $PORT); exit(\$c?0:1);" 2>/dev/null; then
            echo "Database is up."
            break
        fi
        if [ "$i" -eq 60 ]; then
            echo "Database did not become ready in time." >&2
            exit 1
        fi
        sleep 2
    done
fi

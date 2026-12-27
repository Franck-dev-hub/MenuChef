#!/usr/bin/env bash
#######################################
# Cuts the prod or preprod stack from the Internet, or opens it again: while the
# flag file is there, Caddy answers 503 to every request by itself.
# Run on the server, from the checkout of the stack, see docs/base/deployment.md.
# Globals:
#   DEPLOY_TARGET   prod or preprod, read from the secrets file of the checkout when unset.
#   TELEGRAM_BOT_TOKEN, TELEGRAM_CHAT_ID, DEPLOY_ENV_FILE
#                   As in pull-deploy.sh.
# Arguments:
#   $1 - on to isolate, off to restore
# Outputs:
#   One line with the new state. Errors on stderr.
# Returns:
#   1 when the stack does not answer as asked, 2 on a wrong argument.
#######################################
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
readonly ROOT
readonly LIB="$ROOT/docker/deploy/lib"
# shellcheck source=lib/common.sh
source "$LIB/common.sh"
# shellcheck source=lib/notify.sh
source "$LIB/notify.sh"

# Each stack has its own checkout: guessing wrong would cut the other one.
find_target() {
    if [[ -f .env.prod.local && -f .env.preprod.local ]]; then
        err "both .env.prod.local and .env.preprod.local exist: set DEPLOY_TARGET"
        return 1
    elif [[ -f .env.prod.local ]]; then
        echo prod
    elif [[ -f .env.preprod.local ]]; then
        echo preprod
    else
        err "no .env.prod.local nor .env.preprod.local in ${ROOT}: run this on the server"
        return 1
    fi
}

# Prints the HTTP status of a path, 000 when Caddy does not answer.
status_of() {
    curl -s -o /dev/null --max-time 1 -w '%{http_code}' "http://127.0.0.1:${PORT}$1" || true
}

isolate() {
    local try

    touch "$ISOLATED_FLAG"
    # Cuts the connections still open, and loads the rule if this Caddy started before it existed.
    PROJECT_IMAGE_TAG=unpinned compose restart -t 1 caddy > /dev/null 2>&1 \
        || err "Caddy did not restart"
    for ((try = 1; try <= 5; try++)); do
        if [[ "$(status_of /)" == 503 && "$(status_of /api)" == 503 ]]; then
            log "${NAME} is isolated"
            notify "$(isolated_message)"
            return 0
        fi
        sleep 1
    done
    err "${NAME} does not answer 503 on port ${PORT}: stop Caddy, or cut the server proxy"
    return 1
}

restore() {
    local status try

    rm -f "$ISOLATED_FLAG"
    for ((try = 1; try <= 5; try++)); do
        status=$(status_of /)
        if [[ "$status" != 503 && "$status" != 000 ]]; then
            log "${NAME} is open again"
            notify "$(restored_message)"
            return 0
        fi
        sleep 1
    done
    err "${NAME} is no longer isolated, but answers ${status} on port ${PORT}: the app is down"
    return 1
}

cd "$ROOT"
[[ "${1:-}" == on || "${1:-}" == off ]] || { err "usage: isolate.sh on|off"; exit 2; }
DEPLOY_TARGET="${DEPLOY_TARGET:-$(find_target)}"
readonly DEPLOY_TARGET
set_target
PROJECT=$(env_value .env PROJECT_NAME)
compose_args "$DEPLOY_TARGET"
PORT=$(layered_value HTTP_PORT)
read_telegram
if [[ "$1" == on ]]; then isolate; else restore; fi

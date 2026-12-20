#!/usr/bin/env bash
#######################################
# Deploys the prod or preprod stack when the api image tagged :prod or :preprod
# changes on the registry: backs up the database, checks out its git tag, pulls
# the images, restarts the stack, probes /health and reports to Telegram. Run by
# launchd every 5 minutes, see docs/base/deployment.md.
# Globals:
#   DEPLOY_TARGET   prod (default) or preprod: the watched tag, the compose project
#                   and every default path below.
#   DEPLOY_DIR      Checkout of this repository, defaults to ~/Server/<name>, where
#                   <name> is the slug, with -preprod for the preprod.
#   BACKUP_DIR      Database dumps, the last 7 kept, defaults to ~/Server/backups/<name>.
#   TELEGRAM_BOT_TOKEN, TELEGRAM_CHAT_ID
#                   Telegram bot and chat, read from DEPLOY_ENV_FILE when unset.
#                   No notification when empty.
#   DEPLOY_ENV_FILE Private env file, defaults to ~/.config/<slug>-deploy/env.
#   DRY_RUN         1 prints the decision and changes nothing.
#   DEMO            1 sends a sample of each Telegram message and changes nothing.
#   XDG_STATE_HOME  Parent of the state folder <name>-deploy, defaults to ~/.local/state.
# Arguments:
#   None
# Outputs:
#   Nothing when the stack is up to date, one line per step during a deploy.
#   Errors on stderr.
# Returns:
#   0 when up to date, deployed or waiting for images, 1 on failure.
#######################################
# The globals below are read by the sourced lib/ files, which shellcheck checks one by one.
# shellcheck disable=SC2034
set -euo pipefail

LIB="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib"
readonly LIB
# shellcheck source=lib/common.sh
source "$LIB/common.sh"
# shellcheck source=lib/registry.sh
source "$LIB/registry.sh"
# shellcheck source=lib/notify.sh
source "$LIB/notify.sh"
# shellcheck source=lib/release.sh
source "$LIB/release.sh"

readonly SLUG=menuchef
readonly DEPLOY_TARGET="${DEPLOY_TARGET:-prod}"
case "$DEPLOY_TARGET" in
    prod)
        readonly NAME=$SLUG
        readonly SECRET_KEYS="APP_SECRET POSTGRES_PASSWORD"
        ;;
    preprod)
        readonly NAME=$SLUG-preprod
        readonly SECRET_KEYS="APP_SECRET POSTGRES_PASSWORD PREPROD_AUTH_USER PREPROD_AUTH_HASH"
        ;;
    *)
        err "DEPLOY_TARGET must be prod or preprod, not ${DEPLOY_TARGET}"
        exit 1
        ;;
esac
readonly SECRETS_FILE=".env.${DEPLOY_TARGET}.local"
readonly WATCHED_TAG=$DEPLOY_TARGET
readonly DEPLOY_DIR="${DEPLOY_DIR:-$HOME/Server/$NAME}"
readonly BACKUP_DIR="${BACKUP_DIR:-$HOME/Server/backups/$NAME}"
readonly DEPLOY_ENV_FILE="${DEPLOY_ENV_FILE:-$HOME/.config/$SLUG-deploy/env}"
readonly DRY_RUN="${DRY_RUN:-0}"
readonly STATE_DIR="${XDG_STATE_HOME:-$HOME/.local/state}/$NAME-deploy"
readonly SERVICES="api frontend"
readonly HEALTH_TRIES=30
readonly HEALTH_DELAY=10
readonly BACKUP_KEEP=7
readonly FINAL_TAG='^v[0-9]+\.[0-9]+\.[0-9]+$'
readonly RC_TAG='^v[0-9]+\.[0-9]+\.[0-9]+-rc\.[0-9]+$'

main() {
    local digest deployed failed status

    cd "$DEPLOY_DIR"
    PROJECT=$(env_value .env PROJECT_NAME)
    compose_args "$DEPLOY_TARGET"
    lock

    REGISTRY_HOST=$(env_value .env DOCKER_REGISTRY)
    REGISTRY_NAMESPACE=${REGISTRY_HOST#*/}
    REGISTRY_HOST=${REGISTRY_HOST%%/*}
    TELEGRAM_BOT_TOKEN="${TELEGRAM_BOT_TOKEN:-}"
    TELEGRAM_CHAT_ID="${TELEGRAM_CHAT_ID:-}"
    if [[ -f "$DEPLOY_ENV_FILE" ]]; then
        [[ -n "$TELEGRAM_BOT_TOKEN" ]] || TELEGRAM_BOT_TOKEN=$(env_value "$DEPLOY_ENV_FILE" TELEGRAM_BOT_TOKEN)
        [[ -n "$TELEGRAM_CHAT_ID" ]] || TELEGRAM_CHAT_ID=$(env_value "$DEPLOY_ENV_FILE" TELEGRAM_CHAT_ID)
    fi
    DEPLOYED_REF=""

    if [[ "${DEMO:-0}" == 1 ]]; then
        notify "$(live_message "DÉMO $(git describe --tags 2>/dev/null || echo vX.Y.Z)")"
        notify "$(failed_message "DÉMO vX.Y.Z")"
        return 0
    fi

    status=0
    digest=$(registry_digest api "$WATCHED_TAG") || status=$?
    if ((status != 0)); then
        # Logged once per outage, so a long one does not fill the log.
        if [[ ! -f "$STATE_DIR/registry-error" ]]; then
            err "cannot read api:${WATCHED_TAG} from ${REGISTRY_HOST} (code ${status})"
            touch "$STATE_DIR/registry-error"
        fi
        return 1
    fi
    rm -f "$STATE_DIR/registry-error"

    deployed=$(cat "$STATE_DIR/deployed" 2>/dev/null || true)
    failed=$(cat "$STATE_DIR/failed" 2>/dev/null || true)

    if [[ "$DRY_RUN" == 1 ]]; then
        echo "remote:   api:${WATCHED_TAG} ${digest}"
        echo "deployed: ${deployed:-none}"
        echo "failed:   ${failed:-none}"
        if [[ "$digest" == "$deployed" || "$digest" == "$failed" ]]; then
            echo "decision: nothing to do"
        else
            echo "decision: deploy"
        fi
        return 0
    fi

    # A failed release is retried only once a new one replaces it.
    [[ "$digest" != "$deployed" && "$digest" != "$failed" ]] || return 0

    status=0
    deploy "$digest" || status=$?

    case "$status" in
        0)
            echo "$digest" > "$STATE_DIR/deployed"
            rm -f "$STATE_DIR/failed"
            log "Deployed ${DEPLOYED_REF}"
            notify "$(live_message "$DEPLOYED_REF")"
            ;;
        3)
            if [[ "$(cat "$STATE_DIR/waiting" 2>/dev/null || true)" != "$digest" ]]; then
                log "Waiting for every image of ${digest}"
                echo "$digest" > "$STATE_DIR/waiting"
            fi
            ;;
        *)
            echo "$digest" > "$STATE_DIR/failed"
            # The stack no longer runs the last good digest: promoting it again must redeploy.
            rm -f "$STATE_DIR/deployed"
            err "deploy of ${digest} failed"
            notify "$(failed_message "${DEPLOYED_REF:-$digest}")"
            return 1
            ;;
    esac
}

# Kept on one line: the git checkout replaces this file while it runs.
main "$@"; exit

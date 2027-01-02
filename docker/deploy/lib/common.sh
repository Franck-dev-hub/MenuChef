#!/usr/bin/env bash
#######################################
# Logging, env file reading and compose helpers, sourced by pull-deploy.sh and isolate.sh.
#######################################
# The globals below are read by the scripts that source this file.
# shellcheck disable=SC2034

readonly SLUG=menuchef
# Beside the Caddyfiles, in the folder Caddy mounts: its rule is in proxy.routes.caddy.
readonly ISOLATED_FLAG=docker/caddy/isolated

# Names the stack of DEPLOY_TARGET and its secrets.
set_target() {
    case "$DEPLOY_TARGET" in
        prod)
            readonly NAME=$SLUG
            readonly SECRET_KEYS="APP_SECRET DATABASE_PASSWORD DATABASE_OWNER_PASSWORD"
            ;;
        preprod)
            readonly NAME=$SLUG-preprod
            readonly SECRET_KEYS="APP_SECRET DATABASE_PASSWORD DATABASE_OWNER_PASSWORD PREPROD_AUTH_USER PREPROD_AUTH_HASH"
            ;;
        *)
            err "DEPLOY_TARGET must be prod or preprod, not ${DEPLOY_TARGET}"
            exit 1
            ;;
    esac
    readonly SECRETS_FILE=".env.${DEPLOY_TARGET}.local"
}

log() {
    echo "$(date '+%F %T') $*"
}

err() {
    echo "$(date '+%F %T') ERROR: $*" >&2
}

# Reads one value without sourcing: an env file is not a shell script.
env_value() {
    sed -n -E "s/^$2=[\"']?([^\"']*)[\"']?$/\1/p" "$1" | tail -n 1
}

# Last non-empty value across the --env-file entries of COMPOSE_ARGS, in their order.
layered_value() {
    local i found value=""

    for ((i = 0; i < ${#COMPOSE_ARGS[@]} - 1; i++)); do
        [[ "${COMPOSE_ARGS[i]}" == --env-file && -f "${COMPOSE_ARGS[i + 1]}" ]] || continue
        found=$(env_value "${COMPOSE_ARGS[i + 1]}" "$1")
        [[ -z "$found" ]] || value=$found
    done
    echo "$value"
}

# The compose files of the target come from docker/stack/, written by the base for its options.
compose_args() {
    local target=$1 file

    COMPOSE_ARGS=()
    [[ "$target" == prod ]] || COMPOSE_ARGS+=(-p "${PROJECT}-${target}")
    while IFS= read -r file; do
        [[ -z "$file" ]] || COMPOSE_ARGS+=(-f "$file")
    done < "docker/stack/${target}"
    COMPOSE_ARGS+=(--env-file .env --env-file .env.prod)
    [[ "$target" == prod ]] || COMPOSE_ARGS+=(--env-file ".env.${target}")
    COMPOSE_ARGS+=(--env-file "$SECRETS_FILE")
}

compose() {
    docker compose "${COMPOSE_ARGS[@]}" "$@"
}

# Prints the highest tag on the commit that matches the pattern, fails when there is none.
tag_at() {
    local tag

    tag=$(git tag --points-at "$1" --sort=-v:refname --list 'v*' | grep -E "$2" | head -n 1) || true
    [[ -n "$tag" ]] && echo "$tag"
}

# Prints the release tag of a commit. The image label chooses the code this server runs: without a
# tag, which only an admin can push, any commit of any branch would do.
release_tag() {
    tag_at "$1" "$FINAL_TAG" && return 0
    [[ "$DEPLOY_TARGET" == preprod ]] && tag_at "$1" "$RC_TAG"
}

# A missing or placeholder secret would run the stack on a value published in the repository.
# $1 is the release about to start: the checkout still holds the one before, without its new options.
check_secrets() {
    local env key value

    if [[ ! -f "$SECRETS_FILE" ]]; then
        err "${SECRETS_FILE} is missing in ${DEPLOY_DIR}"
        return 1
    fi
    env=$(git show "$1:.env") || return 1
    # Every change-me of .env is a secret too: options add their own.
    for key in $SECRET_KEYS $(sed -n -E 's/^([A-Z0-9_]+)=change-me$/\1/p' <<< "$env"); do
        value=$(env_value "$SECRETS_FILE" "$key")
        if [[ -z "$value" || "$value" == change-me ]]; then
            err "${key} is missing, empty or still a placeholder in ${SECRETS_FILE}"
            return 1
        fi
    done
}

# A killed run leaves its lock behind: take it over once its process is gone.
lock() {
    local pid

    mkdir -p "$STATE_DIR"
    if ! mkdir "$STATE_DIR/lock" 2>/dev/null; then
        pid=$(cat "$STATE_DIR/lock/pid" 2>/dev/null || true)
        if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
            exit 0
        fi
        log "Taking over the stale lock of process ${pid:-unknown}"
    fi
    echo $$ > "$STATE_DIR/lock/pid"
    trap 'rm -rf "$STATE_DIR/lock"' EXIT
}

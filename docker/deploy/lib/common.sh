#!/usr/bin/env bash
#######################################
# Logging, env file reading and compose helpers, sourced by pull-deploy.sh.
#######################################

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

# A missing or placeholder secret would run the stack on a value published in the repository.
check_secrets() {
    local key value

    if [[ ! -f "$SECRETS_FILE" ]]; then
        err "${SECRETS_FILE} is missing in ${DEPLOY_DIR}"
        return 1
    fi
    # Every change-me of .env is a secret too: options add their own.
    for key in $SECRET_KEYS $(sed -n -E 's/^([A-Z0-9_]+)=change-me$/\1/p' .env); do
        value=$(layered_value "$key")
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

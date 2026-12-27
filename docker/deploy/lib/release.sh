#!/usr/bin/env bash
#######################################
# Backup, health probe and the deploy itself, sourced by pull-deploy.sh.
#######################################

# Migrations run on start: rolling back a schema change needs the data from before it.
backup() {
    local running ref file old

    running=$(compose ps -q --status running database) || return 1
    if [[ -z "$running" ]]; then
        log "No running database, no backup"
        return 0
    fi

    mkdir -p "$BACKUP_DIR" && chmod 700 "$BACKUP_DIR" || return 1
    ref=$(tag_at HEAD "$FINAL_TAG" || tag_at HEAD "$RC_TAG" || git rev-parse --short HEAD) || return 1
    file="${BACKUP_DIR}/$(date '+%Y%m%d-%H%M%S')-${ref}.dump"
    log "Backing up the database to ${file}"
    # Escaped dollars: the container expands its own variables, so no secret reaches the command line.
    if ! (umask 077 && compose exec -T database sh -c "pg_dump -Fc -U \"\$POSTGRES_USER\" -d \"\$POSTGRES_DB\"" > "$file"); then
        rm -f "$file"
        err "database backup failed"
        return 1
    fi

    find "$BACKUP_DIR" -maxdepth 1 -type f -name '*.dump' | sort -r | tail -n "+$((BACKUP_KEEP + 1))" \
        | while IFS= read -r old; do rm -f "$old"; done
}

wait_for_health() {
    local try

    for ((try = 1; try <= HEALTH_TRIES; try++)); do
        if compose exec -T api curl -fsS --max-time 5 http://localhost:8000/health > /dev/null 2>&1; then
            return 0
        fi
        sleep "$HEALTH_DELAY"
    done
    return 1
}

# Runs behind ||, where set -e is off: each step returns 1 itself, 3 means release incomplete.
deploy() {
    local digest=$1 image labels revision version service

    image="${REGISTRY_HOST}/${REGISTRY_NAMESPACE}/api"
    docker pull -q "${image}@${digest}" > /dev/null || return 1
    labels=$(docker image inspect "${image}@${digest}" --format \
        '{{index .Config.Labels "org.opencontainers.image.revision"}} {{index .Config.Labels "org.opencontainers.image.version"}}') \
        || return 1
    read -r revision version <<< "$labels" || true
    if [[ -z "$revision" ]]; then
        err "${image}@${digest} has no revision label"
        return 1
    fi

    # The images are pushed one by one: wait until the whole release is there.
    for service in $SERVICES; do
        registry_digest "$service" "sha-${revision}" > /dev/null || return 3
    done
    log "New api:${WATCHED_TAG} digest ${digest}"

    # Before any change, so a missing secret leaves the repository and the stack as they are.
    check_secrets || return 1

    # Pinned to the revision, so a push during the deploy cannot mix two releases.
    export PROJECT_IMAGE_TAG="sha-${revision}"
    backup || return 1

    git fetch -q --tags --force origin || return 1
    # The image label holds the rc: a final tag on the same commit names the prod release.
    if ! DEPLOYED_REF=$(tag_at "$revision" "$FINAL_TAG"); then
        if [[ "$version" == v* ]] && git rev-parse -q --verify "refs/tags/${version}" > /dev/null; then
            DEPLOYED_REF=$version
        else
            DEPLOYED_REF=$revision
        fi
    fi
    log "Checking out ${DEPLOYED_REF}"
    git checkout -q "$DEPLOYED_REF" || return 1
    # The checkout may change the options, so the compose files are read again.
    compose_args "$DEPLOY_TARGET"

    # Shown in the app: the same image runs under an rc tag, then under the final one.
    export APP_VERSION="$DEPLOYED_REF"
    log "Pulling ${PROJECT_IMAGE_TAG}"
    compose pull -q || return 1
    log "Starting the stack"
    compose up -d --remove-orphans || return 1
    # Compose does not see a change inside the mounted Caddyfiles: Caddy would keep its old rules.
    compose restart -t 5 caddy || return 1

    log "Waiting for /health"
    if ! wait_for_health; then
        err "/health did not answer after $((HEALTH_TRIES * HEALTH_DELAY)) seconds"
        return 1
    fi

    docker image prune -f > /dev/null || true
}

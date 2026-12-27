#!/usr/bin/env bash
#######################################
# Refreshes the files served at /downloads/, sourced by pull-deploy.sh.
#######################################

# A downloads-* service copies its image into the site. Its workflow ends long after the api's
# images, so it is followed apart from the deploy. A tag not pushed yet is no error.
refresh_downloads() {
    local service digest

    for service in $(compose --profile downloads config --services 2> /dev/null | grep '^downloads-'); do
        digest=$(registry_digest "$service" "$WATCHED_TAG") || continue
        [[ "$digest" != "$(cat "$STATE_DIR/$service" 2> /dev/null || true)" ]] || continue
        if [[ "$DRY_RUN" == 1 ]]; then
            echo "decision: refresh ${service}"
            continue
        fi
        if compose --profile downloads pull -q "$service" \
            && compose --profile downloads run --rm "$service" > /dev/null; then
            echo "$digest" > "$STATE_DIR/$service"
            log "Refreshed ${service}"
        else
            err "refresh of ${service} failed"
        fi
    done
}

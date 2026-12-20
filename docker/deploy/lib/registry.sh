#!/usr/bin/env bash
#######################################
# Reads image digests from the registry, sourced by pull-deploy.sh.
#######################################

readonly MANIFEST_TYPES="application/vnd.oci.image.index.v1+json,application/vnd.oci.image.manifest.v1+json,application/vnd.docker.distribution.manifest.list.v2+json,application/vnd.docker.distribution.manifest.v2+json"

# Returns 1 when the tag does not exist, 2 when the registry fails.
registry_digest() {
    local repository="${REGISTRY_NAMESPACE}/$1" tag=$2 token headers status

    token=$(curl -fsS --max-time 20 \
        "https://${REGISTRY_HOST}/token?scope=repository:${repository}:pull" | jq -r .token) || return 2
    headers=$(curl -sSI --max-time 20 -H "Authorization: Bearer ${token}" -H "Accept: ${MANIFEST_TYPES}" \
        "https://${REGISTRY_HOST}/v2/${repository}/manifests/${tag}" | tr -d '\r') || return 2
    status=$(echo "$headers" | awk 'NR == 1 { print $2 }')

    case "$status" in
        200) echo "$headers" | awk -F': ' 'tolower($1) == "docker-content-digest" { print $2 }' ;;
        404) return 1 ;;
        *) return 2 ;;
    esac
}

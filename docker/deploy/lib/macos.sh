#!/usr/bin/env bash
#######################################
# Builds the macOS app of the desktop option on this Mac, sourced by pull-deploy.sh.
#######################################

# Only a Mac builds a .dmg, and GitHub bills its macOS runners: the server builds the deployed tag.
# Once per final tag: a failed build waits for the next release, as a failed deploy does.
build_macos() {
    local desktop="$DEPLOY_DIR/apps/desktop" tag

    [[ "$DEPLOY_TARGET" == prod && "$(uname -s)" == Darwin ]] || return 0
    [[ -f "$desktop/electron-builder.yml" ]] || return 0
    tag=$(tag_at HEAD "$FINAL_TAG") || return 0
    [[ "$tag" != "$(cat "$STATE_DIR/macos" 2> /dev/null || true)" ]] || return 0
    if [[ "$DRY_RUN" == 1 ]]; then
        echo "decision: build macOS ${tag}"
        return 0
    fi

    echo "$tag" > "$STATE_DIR/macos"
    log "Building macOS ${tag}"
    if ! command -v corepack > /dev/null; then
        err "macOS build of ${tag} skipped: install Node.js, which brings corepack"
        return 0
    fi
    # The web of the running frontend: the release's own build, with no Angular toolchain here.
    rm -rf "$desktop/web" "$desktop/release-macos"
    if compose cp frontend:/usr/share/nginx/html "$desktop/web" \
        && (cd "$desktop" && corepack pnpm install --frozen-lockfile \
            && corepack pnpm build \
            && corepack pnpm exec electron-builder --mac \
                -c.extraMetadata.version="${tag#v}" -c.directories.output=release-macos \
            && node manifest.mjs release-macos) > "$STATE_DIR/macos.log" 2>&1 \
        && compose --profile macos run --rm publish-macos > /dev/null; then
        log "Published macOS ${tag}"
    else
        err "macOS build of ${tag} failed: see ${STATE_DIR}/macos.log"
    fi
}

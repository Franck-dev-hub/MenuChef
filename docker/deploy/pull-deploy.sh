#!/usr/bin/env bash
#######################################
# Deploys MenuChef when its API image changed on GHCR, run by launchd every 5 minutes.
# Globals:
#   MENUCHEF_ENV (read, prod or preprod)
#   MENUCHEF_DIR (read, the clone, ~/Server/menuchef or ~/Server/menuchef-preprod by default)
#   DRY_RUN (read, 1 prints the commands that change something instead of running them)
#   DEMO (read, 1 sends a sample of each Telegram message and deploys nothing)
#   TELEGRAM_BOT_TOKEN, TELEGRAM_CHAT_ID (read from the env file, optional)
#   PROJECT_URL, PROJECT_ACCESS (read from the env file, shown in the deploy message)
# Arguments:
#   None
# Outputs:
#   One line per step on stdout, errors on stderr
# Returns:
#   1 when the deployment is refused or fails
#######################################
set -euo pipefail
# Dumps and state files readable by their owner only.
umask 077

readonly IMAGE_REPO=ghcr.io/franck-dev-hub/menuchef
readonly KEEP_DUMPS=7
readonly HEALTH_TRIES=30

ENV="${MENUCHEF_ENV:-}"
DIR=''
ENV_FILE=''
STATE_DIR=''
DIGEST=''

log() {
  printf '%s [%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "${ENV:-?}" "$*"
}

notify() {
  if [[ -z "${TELEGRAM_BOT_TOKEN:-}" || -z "${TELEGRAM_CHAT_ID:-}" ]]; then
    return 0
  fi
  if [[ "${DRY_RUN:-}" == 1 ]]; then
    log "DRY_RUN: Telegram message: $1"
    return 0
  fi
  # The URL goes through stdin, so the token never shows in the process list.
  printf 'url = "https://api.telegram.org/bot%s/sendMessage"\n' "${TELEGRAM_BOT_TOKEN}" \
    | curl -fsS -m 10 -o /dev/null -K - \
      --data-urlencode "chat_id=${TELEGRAM_CHAT_ID}" \
      --data-urlencode "text=$1" \
      --data-urlencode parse_mode=HTML \
      --data-urlencode 'link_preview_options={"is_disabled":true}' || log "Telegram message not sent"
}

# Who can reach the stack, and where, for the deploy message.
access_word() {
  case "${PROJECT_ACCESS:-}" in
    public) printf public ;;
    private) printf privé ;;
  esac
}

# The message is HTML: a failure reason may hold <, > or &.
html() {
  sed -e 's/&/\&amp;/g' -e 's/</\&lt;/g' -e 's/>/\&gt;/g' <<< "$1"
}

live_message() {
  printf '🟢 <b>%s - DEPLOY</b> %s\nmenuchef\n<code>%s en ligne</code>\n%s' \
    "$(tr '[:lower:]' '[:upper:]' <<< "${ENV}")" "$(access_word)" "$1" "${PROJECT_URL:-}"
}

failed_message() {
  printf '🔴 <b>%s - DEPLOY</b> %s\nmenuchef\n<code>en échec : %s</code>\n~/Library/Logs/menuchef-%s-deploy.log' \
    "$(tr '[:lower:]' '[:upper:]' <<< "${ENV}")" "$(access_word)" "$(html "$1")" "${ENV}"
}

# Records the digest as failed, so the next runs leave it alone until a new image comes.
fail() {
  log "ERROR: $*" >&2
  if [[ -n "${DIGEST}" && "${DRY_RUN:-}" != 1 ]]; then
    printf '%s\n' "${DIGEST}" > "${STATE_DIR}/failed-digest"
  fi
  notify "$(failed_message "$*")"
  exit 1
}

run() {
  if [[ "${DRY_RUN:-}" == 1 ]]; then
    log "DRY_RUN: $*"
  else
    "$@"
  fi
}

compose() {
  docker compose -f "compose.${ENV}.yaml" --env-file "${ENV_FILE}" "$@"
}

check_secrets() {
  local required='APP_SECRET POSTGRES_PASSWORD'
  local key value missing=''
  if [[ "${ENV}" == preprod ]]; then
    required="${required} BASIC_AUTH_USER BASIC_AUTH_HASH"
  fi
  for key in ${required}; do
    value="${!key:-}"
    if [[ -z "${value}" || "${value}" == change-me ]]; then
      missing="${missing} ${key}"
    fi
  done
  if [[ -n "${missing}" ]]; then
    fail "missing or change-me in ${ENV_FILE}:${missing}"
  fi
}

dump_database() {
  local backup_dir="${HOME}/Server/backups/menuchef-${ENV}"
  local dump dumps
  if ! grep -qx database <<< "$(compose ps --status running --services)"; then
    log "No running database, no dump"
    return 0
  fi
  dump="${backup_dir}/menuchef-${ENV}-$(date '+%Y%m%d-%H%M%S').sql.gz"
  if [[ "${DRY_RUN:-}" == 1 ]]; then
    log "DRY_RUN: pg_dump to ${dump}, keeping the last ${KEEP_DUMPS}"
    return 0
  fi
  mkdir -p "${backup_dir}"
  # Written aside first, so a broken dump never counts among the kept ones.
  compose exec -T database pg_dump -U menuchef menuchef | gzip > "${dump}.part" \
    || fail "pg_dump failed"
  mv "${dump}.part" "${dump}"
  log "Dump written: ${dump}"
  # The glob sorts by name, which is the date: the oldest come first.
  dumps=("${backup_dir}"/menuchef-"${ENV}"-*.sql.gz)
  if ((${#dumps[@]} > KEEP_DUMPS)); then
    rm -f "${dumps[@]:0:${#dumps[@]}-KEEP_DUMPS}"
  fi
}

wait_for_api() {
  local try
  for ((try = 1; try <= HEALTH_TRIES; try++)); do
    if compose exec -T frontend wget -q -O /dev/null http://api:8080/api; then
      return 0
    fi
    sleep 2
  done
  return 1
}

main() {
  local deployed='' failed='' version

  case "${ENV}" in
    prod) DIR="${MENUCHEF_DIR:-${HOME}/Server/menuchef}" ;;
    preprod) DIR="${MENUCHEF_DIR:-${HOME}/Server/menuchef-preprod}" ;;
    *)
      log "ERROR: MENUCHEF_ENV must be prod or preprod" >&2
      exit 1
      ;;
  esac
  cd "${DIR}"
  ENV_FILE=".env.${ENV}.local"
  STATE_DIR="${HOME}/.local/state/menuchef-${ENV}"
  mkdir -p "${STATE_DIR}"

  if [[ ! -f "${ENV_FILE}" ]]; then
    fail "${DIR}/${ENV_FILE} is missing"
  fi
  set -a
  # shellcheck source=/dev/null
  . "./${ENV_FILE}"
  set +a

  if [[ "${DEMO:-}" == 1 ]]; then
    notify "$(live_message "DÉMO $(git describe --tags 2>/dev/null || echo vX.Y.Z)")"
    notify "$(failed_message "DÉMO docker compose pull failed")"
    exit 0
  fi

  # No fail() here: a registry outage would send a message every 5 minutes.
  if ! DIGEST="$(docker buildx imagetools inspect "${IMAGE_REPO}/api:${ENV}" --format '{{.Manifest.Digest}}')"; then
    log "ERROR: cannot read ${IMAGE_REPO}/api:${ENV} on GHCR" >&2
    exit 1
  fi
  [[ -f "${STATE_DIR}/deployed-digest" ]] && deployed="$(cat "${STATE_DIR}/deployed-digest")"
  [[ -f "${STATE_DIR}/failed-digest" ]] && failed="$(cat "${STATE_DIR}/failed-digest")"
  if [[ "${DIGEST}" == "${deployed}" || "${DIGEST}" == "${failed}" ]]; then
    exit 0
  fi
  log "New image ${DIGEST}"

  check_secrets
  dump_database

  run compose pull --quiet || fail "docker compose pull failed"
  if [[ "${DRY_RUN:-}" == 1 ]]; then
    version='<version of the pulled image>'
  else
    version="$(docker image inspect --format '{{ index .Config.Labels "org.opencontainers.image.version" }}' \
      "${IMAGE_REPO}/api:${ENV}")" || fail "cannot read the version of the pulled image"
    [[ -n "${version}" ]] || fail "the image has no org.opencontainers.image.version label"
  fi
  run git fetch --quiet --tags --force origin || fail "git fetch failed"
  run git checkout --quiet --detach "refs/tags/${version}" || fail "git checkout ${version} failed"

  # From here the stack leaves the deployed version: a rollback to it must redeploy.
  run rm -f "${STATE_DIR}/deployed-digest"
  run compose up -d --quiet-pull --remove-orphans || fail "docker compose up failed"
  if [[ "${DRY_RUN:-}" != 1 ]] && ! wait_for_api; then
    fail "${version}: /api did not answer 200"
  fi

  if [[ "${DRY_RUN:-}" != 1 ]]; then
    printf '%s\n' "${DIGEST}" > "${STATE_DIR}/deployed-digest"
    rm -f "${STATE_DIR}/failed-digest"
  fi
  log "Deployed ${version}"
  notify "$(live_message "${version}")"
}

# Called last: bash has read the whole script before git checkout rewrites it.
main "$@"

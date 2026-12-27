#!/usr/bin/env bash
#######################################
# Telegram messages, sourced by pull-deploy.sh and isolate.sh.
#######################################

read_telegram() {
    local file="${DEPLOY_ENV_FILE:-$HOME/.config/$SLUG-deploy/env}"

    TELEGRAM_BOT_TOKEN="${TELEGRAM_BOT_TOKEN:-}"
    TELEGRAM_CHAT_ID="${TELEGRAM_CHAT_ID:-}"
    [[ -f "$file" ]] || return 0
    [[ -n "$TELEGRAM_BOT_TOKEN" ]] || TELEGRAM_BOT_TOKEN=$(env_value "$file" TELEGRAM_BOT_TOKEN)
    [[ -n "$TELEGRAM_CHAT_ID" ]] || TELEGRAM_CHAT_ID=$(env_value "$file" TELEGRAM_CHAT_ID)
}

# Who can reach the stack, for the deploy message.
access_word() {
    case "$(layered_value PROJECT_ACCESS)" in
        public) echo public ;;
        private) echo privé ;;
    esac
}

live_message() {
    local state="en ligne"

    [[ ! -f "$ISOLATED_FLAG" ]] || state="déployé, site toujours isolé"
    printf '🟢 <b>%s - DEPLOY</b> %s\n%s\n<code>%s %s</code>\n%s' \
        "$(tr '[:lower:]' '[:upper:]' <<< "$DEPLOY_TARGET")" "$(access_word)" "$NAME" "$1" "$state" "$(layered_value DEFAULT_URI)"
}

isolated_message() {
    printf '⛔ <b>%s - ISOLÉ</b>\n%s\n<code>castor prod:restore</code> pour rouvrir' \
        "$(tr '[:lower:]' '[:upper:]' <<< "$DEPLOY_TARGET")" "$NAME"
}

restored_message() {
    printf '🟢 <b>%s - ROUVERT</b>\n%s\n%s' \
        "$(tr '[:lower:]' '[:upper:]' <<< "$DEPLOY_TARGET")" "$NAME" "$(layered_value DEFAULT_URI)"
}

failed_message() {
    printf '🔴 <b>%s - DEPLOY</b> %s\n%s\n<code>%s en échec</code>\n~/Library/Logs/%s-deploy.log' \
        "$(tr '[:lower:]' '[:upper:]' <<< "$DEPLOY_TARGET")" "$(access_word)" "$NAME" "$1" "$NAME"
}

# The token goes through stdin: on the command line, ps would show it to every user.
notify() {
    [[ -n "$TELEGRAM_BOT_TOKEN" && -n "$TELEGRAM_CHAT_ID" ]] || return 0
    printf 'url = "https://api.telegram.org/bot%s/sendMessage"\n' "$TELEGRAM_BOT_TOKEN" \
        | curl -fsS --max-time 20 -o /dev/null -K - \
            --data-urlencode "chat_id=${TELEGRAM_CHAT_ID}" --data-urlencode "text=$1" \
            --data-urlencode parse_mode=HTML --data-urlencode 'link_preview_options={"is_disabled":true}' \
        || err "Telegram notification failed"
}

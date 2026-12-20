#!/usr/bin/env bash
#######################################
# Telegram messages of a deploy, sourced by pull-deploy.sh.
#######################################

# Who can reach the stack, for the deploy message.
access_word() {
    case "$(layered_value PROJECT_ACCESS)" in
        public) echo public ;;
        private) echo privé ;;
    esac
}

live_message() {
    printf '🟢 <b>%s - DEPLOY</b> %s\n%s\n<code>%s en ligne</code>\n%s' \
        "$(tr '[:lower:]' '[:upper:]' <<< "$DEPLOY_TARGET")" "$(access_word)" "$NAME" "$1" "$(layered_value DEFAULT_URI)"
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

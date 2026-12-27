#!/usr/bin/env bash
# Flags each "[To complete" or "[À compléter" left in the app's texts: error stops the job, warning only notes.
set -euo pipefail

level=${1:-error}
if ! found=$(git grep -nE '\[(To complete|À compléter)' -- apps); then
  exit 0
fi
while IFS= read -r match; do
  file=${match%%:*}
  rest=${match#*:}
  echo "::${level} file=${file},line=${rest%%:*}::A placeholder is left: fill it in before going live"
done <<< "$found"
[[ "$level" == warning ]] || exit 1

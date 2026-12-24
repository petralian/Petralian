#!/usr/bin/env bash
# Upsert production env keys into petralian .env (from CI env vars). No-op when vars unset.
set -euo pipefail

APP_DIR="${APP_DIR:-/www/wwwroot/petralian}"
ENV_FILE="${ENV_FILE:-$APP_DIR/.env}"

set_env_key() {
  local file="$1" key="$2" value="$3"
  [[ -z "$file" || -z "$value" ]] && return 0
  if grep -q "^${key}=" "$file" 2>/dev/null; then
    sed -i "s|^${key}=.*|${key}=${value}|" "$file"
  else
    echo "${key}=${value}" >>"$file"
  fi
}

cd "$APP_DIR"
touch "$ENV_FILE"

changed=0
for key in POST_PREVIEW_SECRET; do
  val="${!key:-}"
  [[ -z "$val" ]] && continue
  prev="$(grep -E "^${key}=" "$ENV_FILE" 2>/dev/null | cut -d= -f2- | head -1 || true)"
  if [[ "$prev" != "$val" ]]; then
    set_env_key "$ENV_FILE" "$key" "$val"
    changed=1
  fi
done

if [[ "$changed" == 1 ]]; then
  echo "==> Updated $ENV_FILE keys; reloading PM2"
  pm2 reload ecosystem.config.cjs --update-env
else
  echo "==> No .env changes from CI env sync"
fi
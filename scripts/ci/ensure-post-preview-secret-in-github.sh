#!/usr/bin/env bash
# If POST_PREVIEW_SECRET is missing from GitHub Environment Production, copy from VPS .env via SSH.
# Requires: PETRALIAN_ADMIN_PAT (repo secret), VPS_HOST, VPS_USER, VPS_SSH_KEY
set -euo pipefail

REPO="${GITHUB_REPOSITORY:-petralian/Petralian}"
ENV_NAME="${GITHUB_ENV_NAME:-Production}"

if [[ -z "${PETRALIAN_ADMIN_PAT:-}" ]]; then
  echo "::warning::PETRALIAN_ADMIN_PAT unset — cannot persist POST_PREVIEW_SECRET to GitHub"
  exit 0
fi

export GH_TOKEN="$PETRALIAN_ADMIN_PAT"

if gh secret list --env "$ENV_NAME" -R "$REPO" --json name -q '.[].name' 2>/dev/null | grep -qx 'POST_PREVIEW_SECRET'; then
  echo "POST_PREVIEW_SECRET already in GitHub environment $ENV_NAME"
  exit 0
fi

KEY_FILE="$(mktemp)"
trap 'rm -f "$KEY_FILE"' EXIT
printf '%s\n' "$VPS_SSH_KEY" >"$KEY_FILE"
chmod 600 "$KEY_FILE"

REMOTE_VAL="$(
  ssh -i "$KEY_FILE" -o StrictHostKeyChecking=no -p 2245 "${VPS_USER}@${VPS_HOST}" \
    "grep -E '^POST_PREVIEW_SECRET=' /www/wwwroot/petralian/.env 2>/dev/null | cut -d= -f2- | head -1" || true
)"

if [[ -z "$REMOTE_VAL" ]]; then
  echo "::error::POST_PREVIEW_SECRET missing on VPS and in GitHub — cannot bootstrap"
  exit 1
fi

printf '%s' "$REMOTE_VAL" | gh secret set POST_PREVIEW_SECRET --env "$ENV_NAME" -R "$REPO"
echo "POST_PREVIEW_SECRET stored in GitHub environment $ENV_NAME (from VPS SSOT)"
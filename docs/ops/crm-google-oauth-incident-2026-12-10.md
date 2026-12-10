# CRM Google OAuth client secret exposure — 2026-12-10

## Summary

Google Cloud reported a publicly exposed OAuth **client secret** for project **Petralian v9** (`petralian-v9-1737375581488`), client `89330189241-4mohfad3aqpqv90b3tib5dm0nfajamcn.apps.googleusercontent.com`, detected at:

`https://crm.petralian.com/authentication/login`

**Root cause:** Perfex CRM admin fields were swapped in `tbloptions`:

| Option | Intended use | Was (wrong) | Fixed |
|--------|----------------|-------------|--------|
| `google_client_id` | Public OAuth client ID for Google Picker (emitted in login JS) | `GOCSPX-…` (client **secret**) | OAuth client ID |
| `google_api_key` | Google **Maps / Calendar API key** (also emitted as `google_api` in JS) | OAuth client ID | Cleared |

Perfex does **not** have a setting for an OAuth client secret on the Google / Picker screen. Client secrets belong in server-side integrations only (e.g. **Setup → Settings → Email → Google** uses `google_mail_client_secret`, which is not injected into the login page).

**Leak was not in GitHub** — CRM lives on the VPS only (`/www/wwwroot/crm.petralian.com`). See `fleet-repos/ops/services.yaml` → `services.crm`.

## What Perfex exposes (by design)

From `application/helpers/themes_helper.php` (stock Perfex):

- `var google_client_id` → `get_option('google_client_id')` — **public** client ID
- `var google_api` → `get_option('google_api_key')` — Maps API key (treat as sensitive; not an OAuth secret)

Never paste `GOCSPX-*` into either field.

## Admin UI (correct values)

1. Sign in to **Perfex admin** on `https://crm.petralian.com/admin`
2. **Setup → Settings → Google** (tab)
3. **Google API Key** — Maps/Calendar key only, or leave blank if unused
4. **Google API Client ID** — OAuth 2.0 client ID ending in `.apps.googleusercontent.com`
5. **Google Picker** — enable only if needed; still no secret field here
6. **Email / Gmail** — separate **Client ID** and **Client Secret** under email settings; secret must stay server-side only

## Regression (same day, post GCP rotation)

After Nathan **reset the OAuth client secret** in GCP, the new `GOCSPX-*` value was saved in Perfex **Setup → Settings → Google → Google API Key** (`tbloptions.google_api_key`). Stock Perfex always prints that option as `google_api` in client-area JS (`themes_helper.php`), including `/authentication/login`, so the **new** secret was public within minutes.

DB-only correction is not enough: mis-typed secrets must be **stripped before JS output**.

## VPS fix applied (2026-12-10)

Cloud agent via SSH (`VPS_SSH_KEY`, port **2245**, host from `VPS_HOST` / inventory `46.224.49.175`):

1. **`tbloptions`:** `google_client_id` → public OAuth client ID; `google_api_key` cleared when value matches `GOCSPX-*` (Maps key field must not hold OAuth secrets).
2. **Code:** Sanitizer helpers inlined in `themes_helper.php`; `admin_helper.php` JS config uses the same functions (canonical source: `deploy/crm-perfex/petralian_google_helper.php`). Re-apply with `scripts/patch-crm-perfex-google-js.sh` after Perfex upgrades.

Verification:

```bash
node scripts/audit-crm-oauth.mjs
curl -sS 'https://crm.petralian.com/authentication/login' | rg 'GOCSPX|google_client_id|google_api'
```

Expect: **no** `GOCSPX-*`; `google_client_id` shows `.apps.googleusercontent.com`; `google_api` empty unless a real Maps key is configured.

## Nathan — GCP rotation (required again after this fix)

The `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` secret (and any prior leak) must be treated as **burned**. Rotate **after** login HTML is clean (`node scripts/audit-crm-oauth.mjs` passes).

1. Open [Google Cloud Console](https://console.cloud.google.com/) → project **Petralian v9**
2. **APIs & Services → Credentials** → OAuth 2.0 Client IDs → client `89330189241-…`
3. **Reset client secret** (or create a new client and retire the old one)
4. **Do not** put the new secret into Perfex **Settings → Google** (Picker). Only use it if you add a **server-side** OAuth flow that stores the secret in PHP/env, not in options echoed to `themes_helper.php`.
5. If that same OAuth client is used for **Gmail** in Perfex, update **Email → Google** client secret with the **new** secret after rotation.
6. In the GCP alert email, confirm remediation once login HTML is clean and the secret is rotated.

## Ongoing checks

- `node scripts/audit-crm-oauth.mjs` — fail on any `GOCSPX-*` in login HTML
- `node scripts/audit-crm-noindex.mjs` — SEO noindex (separate concern)

## Related

- Google SSO module: [`crm-google-sso.md`](crm-google-sso.md)

- CRM host map: `docs/seo/crm-noindex.md`
- Fleet SSOT: `fleet-repos/ops/services.yaml` (`services.crm`)
# Perfex CRM — Sign in with Google (module)

Petralian ships **server-side OAuth** as a Perfex module (`petralian_google_login`). It does not patch core login views; upgrades to Perfex should survive module replacement via `scripts/install-crm-petralian-google-login.sh`.

## Package location

| Artifact | Path |
|----------|------|
| Module source | `deploy/crm-perfex/modules/petralian_google_login/` |
| VPS install | `scripts/install-crm-petralian-google-login.sh` |
| JS leak sanitizer (separate) | `scripts/patch-crm-perfex-google-js.sh` |

The **OAuth client secret** is stored only in `tbloptions.petralian_google_login_client_secret` (encrypted). It is never emitted in login HTML. Keep running `node scripts/audit-crm-oauth.mjs` after CRM Google-related changes.

## GCP (Petralian v9) — Nathan

OAuth client: `89330189241-4mohfad3aqpqv90b3tib5dm0nfajamcn.apps.googleusercontent.com`

**Authorized redirect URIs** — paste exactly one line (no trailing slash, no `index.php`, `https` only):

```
https://crm.petralian.com/petralian_google_login/oauth/callback
```

**Authorized JavaScript origins** — paste exactly:

```
https://crm.petralian.com
```

The module sends this `redirect_uri` on the authorize request (`petralian_google_login_redirect_uri()` from `APP_BASE_URL`). It must match the Console entry byte-for-byte.

Do not paste `GOCSPX-*` into Perfex **Setup → Settings → Google** (Picker / Maps). Set the secret only under **Setup → Google sign-in** in CRM admin.

## VPS install / upgrade

Module versions use Perfex migrations (`migrations/NNN_version_NNN.php`; `Version: 1.0.3` → `103`). After copying files, open **Setup → Modules** and click **Upgrade Database** on `petralian_google_login` if the badge appears (required when `installed_version` lags the header).

```bash
cd /www/wwwroot/petralian && git pull
bash scripts/install-crm-petralian-google-login.sh
# Optional: re-apply core JS sanitizer after Perfex core upgrade
bash scripts/patch-crm-perfex-google-js.sh
node scripts/audit-crm-oauth.mjs
```

SSH: port **2245**, host `46.224.49.175` (see `docs/ops/services.yaml.example` → `services.crm`).

## CRM admin configuration

1. Sign in to `https://crm.petralian.com/admin`
2. **Setup → Google sign-in**
3. Enable staff and/or client login
4. Confirm **OAuth client ID** matches GCP
5. Paste **OAuth client secret** (rotated secret after any public leak), unless Email → Google already uses the **same** OAuth client ID (then the module reuses that encrypted secret).
6. Save

**Fallbacks (no duplicate entry when already set elsewhere):**

| Value | Module field | Fallback |
|-------|----------------|----------|
| Client ID | `petralian_google_login_client_id` | Perfex `google_client_id` (Settings → Google) |
| Client secret | `petralian_google_login_client_secret` | Encrypted `google_mail_client_secret` only if `google_mail_client_id` equals the effective client ID |

Never use `google_api_key` (Maps / `google_api` in JS) for SSO secrets.

## Behaviour

| Surface | Button hook | Start URL |
|---------|-------------|-----------|
| Staff | `after_admin_login_form_start` | `/petralian_google_login/oauth/start?context=staff` (also `/oauth/start/staff`) |
| Client | `clients_login_form_start` | `/petralian_google_login/oauth/start?context=client` (also `/oauth/start/client`) |

After Google returns, the module matches **staff** (`tblstaff.email`) or **contact** (`tblcontacts.email`). It does not auto-create accounts. Staff with 2FA follow the normal Perfex two-factor screens.

## Related

- OAuth leak incident: `docs/ops/crm-google-oauth-incident-2026-12-10.md`
- CRM host: `docs/seo/crm-noindex.md`
#!/usr/bin/env bash
# Install or upgrade Petralian Google Login Perfex module on the CRM VPS.
#
#   bash /www/wwwroot/petralian/scripts/install-crm-petralian-google-login.sh
#
# Optional env:
#   CRM_DIR     default /www/wwwroot/crm.petralian.com
#   REPO_ROOT   default /www/wwwroot/petralian

set -euo pipefail

CRM_DIR="${CRM_DIR:-/www/wwwroot/crm.petralian.com}"
REPO_ROOT="${REPO_ROOT:-/www/wwwroot/petralian}"
MODULE_SRC="${REPO_ROOT}/deploy/crm-perfex/modules/petralian_google_login"
MODULE_DST="${CRM_DIR}/modules/petralian_google_login"
MODULE_VERSION="1.0.3"
# Perfex migrations use stripped digits; tblmodules.installed_version stores semver (e.g. 1.0.3).
INSTALLED_VERSION="${MODULE_VERSION//./}"

if [[ ! -d "$MODULE_SRC" ]]; then
  echo "Missing module source: $MODULE_SRC (git pull petralian repo first)" >&2
  exit 1
fi

rsync -a --delete --exclude='.git' "$MODULE_SRC/" "$MODULE_DST/"
chown -R www:www "$MODULE_DST"

php -r "
define('BASEPATH', 'install');
require '${CRM_DIR}/application/config/app-config.php';
\$m = new mysqli(APP_DB_HOSTNAME, APP_DB_USERNAME, APP_DB_PASSWORD, APP_DB_NAME);
if (\$m->connect_error) { fwrite(STDERR, 'DB failed\n'); exit(1); }
\$name = 'petralian_google_login';
\$res = \$m->query(\"SELECT id FROM tblmodules WHERE module_name='\$name'\");
if (\$res && \$res->num_rows === 0) {
  \$m->query(\"INSERT INTO tblmodules (module_name, installed_version, active) VALUES ('\$name', '${MODULE_VERSION}', 1)\");
  echo \"Registered module in tblmodules\n\";
} else {
  echo \"Module row exists — leave installed_version for Setup → Modules → Upgrade Database, or bump via Perfex UI.\n\";
  \$m->query(\"UPDATE tblmodules SET active=1 WHERE module_name='\$name'\");
}
\$opts = [
  ['petralian_google_login_enable_staff', '1'],
  ['petralian_google_login_enable_client', '1'],
  ['petralian_google_login_client_id', '89330189241-4mohfad3aqpqv90b3tib5dm0nfajamcn.apps.googleusercontent.com'],
  ['petralian_google_login_client_secret', ''],
];
foreach (\$opts as \$o) {
  [\$n, \$v] = \$o;
  \$n = \$m->real_escape_string(\$n);
  \$v = \$m->real_escape_string(\$v);
  \$r = \$m->query(\"SELECT name FROM tbloptions WHERE name='\$n'\");
  if (\$r && \$r->num_rows === 0) {
    \$m->query(\"INSERT INTO tbloptions (name, value, autoload) VALUES ('\$n', '\$v', 1)\");
  }
}
echo \"Options ensured (set OAuth client secret in Setup → Google sign-in)\n\";
\$m->query(\"UPDATE tbloptions SET value='' WHERE name='google_api_key' AND value LIKE 'GOCSPX-%'\");
"

echo "Installed petralian_google_login ${MODULE_VERSION} (${INSTALLED_VERSION}) → ${MODULE_DST}"
echo "Next: Setup → Google sign-in (admin) — paste GOCSPX secret (server-side only)."
echo "GCP redirect URI: https://crm.petralian.com/petralian_google_login/oauth/callback"
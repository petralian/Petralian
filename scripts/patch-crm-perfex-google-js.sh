#!/usr/bin/env bash
# Apply Petralian hardening on Perfex CRM (VPS-only app).
# - Inline sanitizer helpers in themes_helper.php (must load before admin JS)
# - Route themes_helper + admin_helper JS output through sanitizers
# - Clear tbloptions when google_* holds a GOCSPX OAuth secret (wrong admin field)
#
# Run on the VPS as root:
#   bash /www/wwwroot/petralian/scripts/patch-crm-perfex-google-js.sh
#
# CRM path: fleet-repos/ops/services.yaml → services.crm.app_dir

set -euo pipefail

CRM_DIR="${CRM_DIR:-/www/wwwroot/crm.petralian.com}"
REPO_ROOT="${REPO_ROOT:-/www/wwwroot/petralian}"
HELPER_SRC="${REPO_ROOT}/deploy/crm-perfex/petralian_google_helper.php"
THEMES="${CRM_DIR}/application/helpers/themes_helper.php"
ADMIN="${CRM_DIR}/application/helpers/admin_helper.php"

if [[ ! -d "$CRM_DIR" ]]; then
  echo "CRM_DIR not found: $CRM_DIR" >&2
  exit 1
fi

if [[ ! -f "$HELPER_SRC" ]]; then
  echo "Missing helper source (sync petralian repo first): $HELPER_SRC" >&2
  exit 1
fi

export CRM_DIR HELPER_SRC THEMES ADMIN

python3 <<'PY'
import re
from pathlib import Path
import os

themes = Path(os.environ["THEMES"])
admin = Path(os.environ["ADMIN"])
helper_src = Path(os.environ["HELPER_SRC"])

text = themes.read_text()
fn_block = helper_src.read_text()
m = re.search(
    r"function petralian_google_client_id_for_js\(\).*?^}\n",
    fn_block,
    re.S | re.M,
)
m2 = re.search(
    r"function petralian_google_api_key_for_js\(\).*?^}\n",
    fn_block,
    re.S | re.M,
)
if not m or not m2:
    raise SystemExit("could not read sanitizer functions from petralian_google_helper.php")
functions = (
    "/**\n"
    " * Petralian: never expose OAuth client secrets or misplaced client IDs in public JS.\n"
    " */\n"
    + m.group(0)
    + "\n"
    + m2.group(0)
    + "\n"
)

marker = "defined('BASEPATH') or exit('No direct script access allowed');\n"
if "function petralian_google_client_id_for_js" not in text:
    text = text.replace(marker, marker + "\n" + functions, 1)
else:
    start = text.find("/**\n * Petralian: never expose")
    end = text.find("/**\n * Customers area dedicated theme functions", start)
    if start != -1 and end != -1:
        text = text[:start] + functions + "\n" + text[end:]

replacements = [
    (
        "google_client_id: \"<?php echo get_option('google_client_id'); ?>\"",
        "google_client_id: \"<?php echo petralian_google_client_id_for_js(); ?>\"",
    ),
    (
        "google_api: \"<?php echo get_option('google_api_key'); ?>\"",
        "google_api: \"<?php echo petralian_google_api_key_for_js(); ?>\"",
    ),
    (
        "var google_client_id = \"<?php echo get_option('google_client_id'); ?>\";",
        "var google_client_id = \"<?php echo petralian_google_client_id_for_js(); ?>\";",
    ),
    (
        "var google_api = \"<?php echo get_option('google_api_key'); ?>\";",
        "var google_api = \"<?php echo petralian_google_api_key_for_js(); ?>\";",
    ),
]
for old, new in replacements:
    text = text.replace(old, new)
themes.write_text(text)

atext = admin.read_text()
for old, new in [
    (
        "'google_client_id'                            => get_option('google_client_id')",
        "'google_client_id'                            => petralian_google_client_id_for_js()",
    ),
    (
        "'google_api'                                  => get_option('google_api_key')",
        "'google_api'                                  => petralian_google_api_key_for_js()",
    ),
    (
        "'app_google_client_id'                        => get_option('google_client_id')",
        "'app_google_client_id'                        => petralian_google_client_id_for_js()",
    ),
]:
    atext = atext.replace(old, new)
admin.write_text(atext)
print("Perfex JS sanitizers wired")
PY

php -l "$THEMES" >/dev/null
php -l "$ADMIN" >/dev/null

php -r "
define('BASEPATH', 'patch');
require '${CRM_DIR}/application/config/app-config.php';
\$m = new mysqli(APP_DB_HOSTNAME, APP_DB_USERNAME, APP_DB_PASSWORD, APP_DB_NAME);
if (\$m->connect_error) { fwrite(STDERR, 'DB connect failed\n'); exit(1); }
\$m->query(\"UPDATE tbloptions SET value='' WHERE name='google_api_key' AND value LIKE 'GOCSPX-%'\");
\$m->query(\"UPDATE tbloptions SET value='' WHERE name='google_client_id' AND value LIKE 'GOCSPX-%'\");
echo 'tbloptions sanitized for GOCSPX\n';
"

echo "Done. Run: node ${REPO_ROOT}/scripts/audit-crm-oauth.mjs"
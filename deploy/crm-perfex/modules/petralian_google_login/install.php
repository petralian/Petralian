<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Keep in sync with petralian_google_login.php `Version:` header (dots stripped → migration NNN).
define('PETRALIAN_GOOGLE_LOGIN_VERSION', '1.0.3');

/**
 * Idempotent default options (activation + migration 100).
 */
function petralian_google_login_install_options()
{
    add_option('petralian_google_login_enable_staff', '1');
    add_option('petralian_google_login_enable_client', '1');
    add_option(
        'petralian_google_login_client_id',
        '89330189241-4mohfad3aqpqv90b3tib5dm0nfajamcn.apps.googleusercontent.com'
    );
    add_option('petralian_google_login_client_secret', '');
}

petralian_google_login_install_options();
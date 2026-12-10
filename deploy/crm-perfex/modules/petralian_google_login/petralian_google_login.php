<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Petralian Google Login
Description: Sign in with Google for staff admin and client login (server-side OAuth; no secret in JS).
Version: 1.0.3
Requires at least: 2.3.*
*/

define('PETRALIAN_GOOGLE_LOGIN_MODULE', 'petralian_google_login');

hooks()->add_action('after_admin_login_form_start', 'petralian_google_login_admin_button');
hooks()->add_action('clients_login_form_start', 'petralian_google_login_client_button');
hooks()->add_action('admin_init', 'petralian_google_login_init_menu');

register_activation_hook(PETRALIAN_GOOGLE_LOGIN_MODULE, 'petralian_google_login_activation');
register_language_files(PETRALIAN_GOOGLE_LOGIN_MODULE, [PETRALIAN_GOOGLE_LOGIN_MODULE]);

/**
 * Canonical OAuth redirect URI (must match Google Cloud Console exactly).
 */
function petralian_google_login_redirect_uri()
{
    if (defined('APP_BASE_URL')) {
        return rtrim(APP_BASE_URL, '/') . '/petralian_google_login/oauth/callback';
    }

    return rtrim(site_url('petralian_google_login/oauth/callback'), '/');
}

function petralian_google_login_encryption()
{
    $CI = &get_instance();
    if (! isset($CI->encryption)) {
        $CI->load->library('encryption');
    }

    return $CI->encryption;
}

/**
 * Public OAuth client ID — module option, then Perfex Settings → Google (google_client_id).
 */
function petralian_google_login_get_client_id()
{
    $candidates = [
        get_option('petralian_google_login_client_id'),
        get_option('google_client_id'),
    ];

    foreach ($candidates as $id) {
        $id = trim((string) $id);
        if ($id === '') {
            continue;
        }
        if (preg_match('/^GOCSPX-/i', $id)) {
            continue;
        }
        if (! preg_match('/\.apps\.googleusercontent\.com$/i', $id)) {
            continue;
        }

        return $id;
    }

    return '';
}

/**
 * OAuth client secret — module encrypted option, then Email → Google (same client ID only).
 * Never reads google_api_key (Maps key slot; must not be used for SSO).
 */
function petralian_google_login_get_client_secret()
{
    $secret = petralian_google_login_decrypt_option('petralian_google_login_client_secret');
    if ($secret !== '') {
        return $secret;
    }

    $clientId     = petralian_google_login_get_client_id();
    $mailClientId = trim((string) get_option('google_mail_client_id'));

    if ($clientId === '' || $mailClientId === '' || ! hash_equals($clientId, $mailClientId)) {
        return '';
    }

    return petralian_google_login_decrypt_option('google_mail_client_secret');
}

function petralian_google_login_decrypt_option($optionName)
{
    $raw = get_option($optionName);
    if ($raw === '' || $raw === null) {
        return '';
    }

    $decrypted = petralian_google_login_encryption()->decrypt($raw);
    if ($decrypted === false || $decrypted === '') {
        return '';
    }

    if (preg_match('/\.apps\.googleusercontent\.com$/i', $decrypted)) {
        return '';
    }

    return $decrypted;
}

function petralian_google_login_is_configured()
{
    return petralian_google_login_get_client_id() !== ''
        && petralian_google_login_get_client_secret() !== '';
}

function petralian_google_login_admin_button()
{
    if (get_option('petralian_google_login_enable_staff') != '1') {
        return;
    }
    if (! petralian_google_login_is_configured()) {
        return;
    }

    petralian_google_login_echo_button(
        site_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/oauth/start?context=staff')
    );
}

function petralian_google_login_client_button()
{
    if (get_option('petralian_google_login_enable_client') != '1') {
        return;
    }
    if (! petralian_google_login_is_configured()) {
        return;
    }

    petralian_google_login_echo_button(
        site_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/oauth/start?context=client')
    );
}

/**
 * Hook callbacks run outside a module controller; load the partial by path.
 */
function petralian_google_login_echo_button($start_url)
{
    $view = module_views_path(PETRALIAN_GOOGLE_LOGIN_MODULE, 'google_button.php');
    if (! is_file($view)) {
        return;
    }

    include $view;
}

function petralian_google_login_init_menu()
{
    if (! is_admin()) {
        return;
    }

    $CI = &get_instance();
    $CI->app_menu->add_setup_menu_item('petralian-google-login', [
        'name'     => _l('petralian_google_login_settings_menu'),
        'href'     => admin_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/settings'),
        'position' => 65,
    ]);
}

function petralian_google_login_activation()
{
    require_once __DIR__ . '/install.php';
}
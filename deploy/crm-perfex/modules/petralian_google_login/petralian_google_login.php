<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Petralian Google Login
Description: Sign in with Google for staff admin and client login (server-side OAuth; no secret in JS).
Version: 1.0.1
Requires at least: 2.3.*
*/

define('PETRALIAN_GOOGLE_LOGIN_MODULE', 'petralian_google_login');

hooks()->add_action('after_admin_login_form_start', 'petralian_google_login_admin_button');
hooks()->add_action('clients_login_form_start', 'petralian_google_login_client_button');
hooks()->add_action('admin_init', 'petralian_google_login_init_menu');

register_activation_hook(PETRALIAN_GOOGLE_LOGIN_MODULE, 'petralian_google_login_activation');
register_language_files(PETRALIAN_GOOGLE_LOGIN_MODULE, [PETRALIAN_GOOGLE_LOGIN_MODULE]);

/**
 * OAuth client ID present (button can render; secret is server-side only).
 */
function petralian_google_login_can_show_button()
{
    $clientId = get_option('petralian_google_login_client_id');

    return $clientId !== '' && $clientId !== null;
}

/**
 * @return bool
 */
function petralian_google_login_is_configured()
{
    return petralian_google_login_can_show_button()
        && petralian_google_login_get_client_secret() !== '';
}

function petralian_google_login_get_client_secret()
{
    $raw = get_option('petralian_google_login_client_secret');
    if ($raw === '' || $raw === null) {
        return '';
    }

    $CI = &get_instance();
    if (! isset($CI->encryption)) {
        $CI->load->library('encryption');
    }

    $decrypted = $CI->encryption->decrypt($raw);

    return $decrypted !== false ? $decrypted : '';
}

function petralian_google_login_admin_button()
{
    if (get_option('petralian_google_login_enable_staff') != '1') {
        return;
    }
    if (! petralian_google_login_can_show_button()) {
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
    if (! petralian_google_login_can_show_button()) {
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

    $start_url = $start_url;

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
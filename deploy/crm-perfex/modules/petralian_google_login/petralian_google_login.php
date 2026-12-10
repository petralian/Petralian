<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Petralian Google Login
Description: Sign in with Google for staff admin and client login (server-side OAuth; no secret in JS).
Version: 1.0.0
Requires at least: 2.3.*
*/

define('PETRALIAN_GOOGLE_LOGIN_MODULE', 'petralian_google_login');

hooks()->add_action('after_admin_login_form_start', 'petralian_google_login_admin_button');
hooks()->add_action('clients_login_form_start', 'petralian_google_login_client_button');
hooks()->add_action('admin_init', 'petralian_google_login_init_menu');

register_activation_hook(PETRALIAN_GOOGLE_LOGIN_MODULE, 'petralian_google_login_activation');
register_language_files(PETRALIAN_GOOGLE_LOGIN_MODULE, [PETRALIAN_GOOGLE_LOGIN_MODULE]);

/**
 * @return bool
 */
function petralian_google_login_is_configured()
{
    $clientId = get_option('petralian_google_login_client_id');
    $secret   = petralian_google_login_get_client_secret();

    return $clientId !== '' && $clientId !== null && $secret !== '';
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
    if (! petralian_google_login_is_configured()) {
        return;
    }

    $CI = &get_instance();
    $data['start_url'] = site_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/oauth/start/staff');
    $CI->load->view(PETRALIAN_GOOGLE_LOGIN_MODULE . '/google_button', $data);
}

function petralian_google_login_client_button()
{
    if (get_option('petralian_google_login_enable_client') != '1') {
        return;
    }
    if (! petralian_google_login_is_configured()) {
        return;
    }

    $CI = &get_instance();
    $data['start_url'] = site_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/oauth/start/client');
    $CI->load->view(PETRALIAN_GOOGLE_LOGIN_MODULE . '/google_button', $data);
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
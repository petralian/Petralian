<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Petralian CRM: sanitize Google options before they are echoed into public/admin JS.
 * Perfex themes_helper.php and admin_helper.php expose google_client_id and google_api
 * on the login page. OAuth client secrets (GOCSPX-*) must never reach the browser.
 */

function petralian_google_client_id_for_js()
{
    $id = get_option('google_client_id');
    if ($id === null || $id === '') {
        return '';
    }
    if (preg_match('/^GOCSPX-/i', $id)) {
        return '';
    }
    return $id;
}

function petralian_google_api_key_for_js()
{
    $key = get_option('google_api_key');
    if ($key === null || $key === '') {
        return '';
    }
    if (preg_match('/^GOCSPX-/i', $key)) {
        return '';
    }
    if (preg_match('/\.apps\.googleusercontent\.com$/i', $key)) {
        return '';
    }
    return $key;
}
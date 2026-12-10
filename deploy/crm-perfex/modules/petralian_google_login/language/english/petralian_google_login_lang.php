<?php

defined('BASEPATH') or exit('No direct script access allowed');

$lang['petralian_google_login_button']          = 'Sign in with Google';
$lang['petralian_google_login_or_divider']      = 'or';
$lang['petralian_google_login_settings_menu']   = 'Google sign-in';
$lang['petralian_google_login_settings']        = 'Google sign-in (SSO)';
$lang['petralian_google_login_enable_staff']    = 'Enable on staff admin login';
$lang['petralian_google_login_enable_client']   = 'Enable on client login';
$lang['petralian_google_login_client_id']       = 'OAuth client ID';
$lang['petralian_google_login_client_secret']   = 'OAuth client secret (server-side only)';
$lang['petralian_google_login_redirect_uris']   = 'Authorized redirect URI (add in Google Cloud Console)';
$lang['petralian_google_login_saved']           = 'Google sign-in settings saved';
$lang['petralian_google_login_not_configured']  = 'Google sign-in is not configured. Set the OAuth client secret under Setup → Google sign-in, or use Email → Google when the client ID matches.';
$lang['petralian_google_login_fallback_hint'] = 'Client ID falls back to Setup → Settings → Google (Google API Client ID) when this field is empty. Client secret falls back to Email → Google only when the mail OAuth client ID matches. Never use the Maps API Key field for SSO.';
$lang['petralian_google_login_effective_client_id'] = 'Effective client ID in use:';
$lang['petralian_google_login_denied']          = 'Google sign-in was cancelled or denied.';
$lang['petralian_google_login_invalid_state']   = 'Invalid sign-in session. Please try again.';
$lang['petralian_google_login_no_account']      = 'No CRM account exists for this Google email.';
$lang['petralian_google_login_inactive']        = 'This account is inactive.';
$lang['petralian_google_login_failed']          = 'Google sign-in failed. Please try again or use email and password.';
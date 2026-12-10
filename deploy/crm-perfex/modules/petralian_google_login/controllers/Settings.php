<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Settings extends AdminController
{
    public function __construct()
    {
        parent::__construct();

        if (! is_admin()) {
            access_denied('petralian_google_login');
        }
    }

    public function index()
    {
        if ($this->input->post()) {
            update_option('petralian_google_login_enable_staff', $this->input->post('petralian_google_login_enable_staff') ? '1' : '0');
            update_option('petralian_google_login_enable_client', $this->input->post('petralian_google_login_enable_client') ? '1' : '0');
            update_option('petralian_google_login_client_id', trim($this->input->post('petralian_google_login_client_id')));

            $secret = $this->input->post('petralian_google_login_client_secret', false);
            if ($secret !== '') {
                update_option('petralian_google_login_client_secret', $this->encryption->encrypt($secret));
            }

            set_alert('success', _l('petralian_google_login_saved'));
            redirect(admin_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/settings'));
        }

        $data['title'] = _l('petralian_google_login_settings');
        $data['redirect_uri'] = site_url('petralian_google_login/oauth/callback');
        $data['client_secret_placeholder'] = petralian_google_login_get_client_secret() !== '' ? '********' : '';

        $this->load->view(PETRALIAN_GOOGLE_LOGIN_MODULE . '/settings', $data);
    }
}
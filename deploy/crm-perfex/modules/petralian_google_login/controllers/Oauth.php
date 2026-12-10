<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property-read Google_oauth_service $google_oauth_service
 */
class Oauth extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('petralian_google_login/google_oauth_service');
    }

    /**
     * @param string $audience staff|client
     */
    public function start($audience = '')
    {
        if ($audience === '' || $audience === null) {
            $audience = $this->input->get('context');
        }

        if ($audience !== 'staff' && $audience !== 'client') {
            show_404();
        }

        if ($audience === 'staff' && get_option('petralian_google_login_enable_staff') != '1') {
            show_404();
        }

        if ($audience === 'client' && get_option('petralian_google_login_enable_client') != '1') {
            show_404();
        }

        if (is_staff_logged_in() && $audience === 'staff') {
            redirect(admin_url());
        }

        if (is_client_logged_in() && $audience === 'client') {
            redirect(site_url());
        }

        $this->google_oauth_service->authorization_redirect($audience);
    }

    public function callback()
    {
        $this->google_oauth_service->handle_callback();
    }
}
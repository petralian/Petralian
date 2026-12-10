<?php

defined('BASEPATH') or exit('No direct script access allowed');

use League\OAuth2\Client\Provider\Google;

class Google_oauth_service
{
    /** @var CI_Controller */
    protected $ci;

    public function __construct()
    {
        $this->ci = &get_instance();
        $this->ci->load->model('authentication_model');
        require_once APPPATH . 'vendor/autoload.php';
    }

    /**
     * @return Google|null
     */
    public function provider()
    {
        $clientId = get_option('petralian_google_login_client_id');
        $secret   = petralian_google_login_get_client_secret();

        if ($clientId === '' || $secret === '') {
            return null;
        }

        return new Google([
            'clientId'     => $clientId,
            'clientSecret' => $secret,
            'redirectUri'  => site_url('petralian_google_login/oauth/callback'),
        ]);
    }

    /**
     * @param 'staff'|'client' $audience
     */
    public function authorization_redirect($audience)
    {
        $provider = $this->provider();
        if ($provider === null) {
            $this->fail(_l('petralian_google_login_not_configured'), $audience);

            return;
        }

        $options = [
            'scope' => ['openid', 'email', 'profile'],
        ];

        $authUrl = $provider->getAuthorizationUrl($options);
        $state   = $provider->getState();

        $this->ci->session->set_userdata([
            'petralian_google_oauth_state'    => $state,
            'petralian_google_oauth_audience' => $audience,
        ]);

        redirect($authUrl);
    }

    /**
     * @return bool
     */
    public function handle_callback()
    {
        $provider = $this->provider();
        if ($provider === null) {
            $this->fail(_l('petralian_google_login_not_configured'));

            return false;
        }

        $audience = $this->ci->session->userdata('petralian_google_oauth_audience');
        $expected = $this->ci->session->userdata('petralian_google_oauth_state');

        $this->ci->session->unset_userdata('petralian_google_oauth_state');
        $this->ci->session->unset_userdata('petralian_google_oauth_audience');

        if (empty($_GET['code'])) {
            $this->fail(_l('petralian_google_login_denied'), $audience);

            return false;
        }

        if (empty($_GET['state']) || $expected === null || ! hash_equals((string) $expected, (string) $_GET['state'])) {
            $this->fail(_l('petralian_google_login_invalid_state'), $audience);

            return false;
        }

        try {
            $token = $provider->getAccessToken('authorization_code', [
                'code' => $_GET['code'],
            ]);
            $owner = $provider->getResourceOwner($token);
            $email = strtolower(trim((string) $owner->getEmail()));

            if ($email === '') {
                throw new Exception('missing email');
            }

            if ($audience === 'staff') {
                return $this->login_staff_by_email($email);
            }

            if ($audience === 'client') {
                return $this->login_client_by_email($email);
            }

            $this->fail(_l('petralian_google_login_invalid_state'));

            return false;
        } catch (Exception $e) {
            log_activity('Petralian Google login failed: ' . $e->getMessage());
            $this->fail(_l('petralian_google_login_failed'), $audience);

            return false;
        }
    }

    protected function login_staff_by_email($email)
    {
        $user = $this->ci->db
            ->where('email', $email)
            ->get(db_prefix() . 'staff')
            ->row();

        if (! $user) {
            $this->fail(_l('petralian_google_login_no_account'), 'staff');

            return false;
        }

        if ((int) $user->active !== 1) {
            $this->fail(_l('petralian_google_login_inactive'), 'staff');

            return false;
        }

        $twoFactorAuth = $user->two_factor_auth_enabled != 0;

        if ($twoFactorAuth) {
            $this->ci->session->set_userdata('_two_factor_auth_established', true);

            if ((int) $user->two_factor_auth_enabled === 1) {
                $this->ci->authentication_model->set_two_factor_auth_code($user->staffid);
                $sent = send_mail_template('staff_two_factor_auth_key', $user);

                if (! $sent) {
                    set_alert('danger', _l('two_factor_auth_failed_to_send_code'));
                    redirect(admin_url('authentication'));
                }

                $this->ci->session->set_userdata('_two_factor_auth_staff_email', $email);
                set_alert('success', _l('two_factor_auth_code_sent_successfully', $email));
                redirect(admin_url('authentication/two_factor'));
            }

            $this->ci->session->set_userdata('tfa_staffid', $user->staffid);
            set_alert('success', _l('enter_two_factor_auth_code_from_mobile'));
            redirect(admin_url('authentication/two_factor/app'));

            return false;
        }

        hooks()->do_action('before_staff_login', [
            'email'  => $email,
            'userid' => $user->staffid,
        ]);

        $this->ci->session->set_userdata([
            'staff_user_id'   => $user->staffid,
            'staff_logged_in' => true,
        ]);

        $this->record_login($user->staffid, true);

        $this->ci->load->model('announcements_model');
        $this->ci->announcements_model->set_announcements_as_read_except_last_one($user->staffid, true);

        maybe_redirect_to_previous_url();
        hooks()->do_action('after_staff_login');
        redirect(admin_url());

        return true;
    }

    protected function login_client_by_email($email)
    {
        $user = $this->ci->db
            ->where('email', $email)
            ->get(db_prefix() . 'contacts')
            ->row();

        if (! $user) {
            $this->fail(_l('petralian_google_login_no_account'), 'client');

            return false;
        }

        if ((int) $user->active !== 1) {
            $this->fail(_l('petralian_google_login_inactive'), 'client');

            return false;
        }

        hooks()->do_action('before_client_login', [
            'email'           => $email,
            'userid'          => $user->userid,
            'contact_user_id' => $user->id,
        ]);

        $this->ci->session->set_userdata([
            'client_user_id'   => $user->userid,
            'contact_user_id'  => $user->id,
            'client_logged_in' => true,
        ]);

        $this->record_login($user->id, false);

        $this->ci->load->model('announcements_model');
        $this->ci->announcements_model->set_announcements_as_read_except_last_one($user->id);

        hooks()->do_action('after_contact_login');
        maybe_redirect_to_previous_url();
        redirect(site_url());

        return true;
    }

    protected function record_login($user_id, $staff)
    {
        $table = db_prefix() . 'contacts';
        $_id   = 'id';

        if ($staff) {
            $table = db_prefix() . 'staff';
            $_id   = 'staffid';
        }

        $this->ci->db->set('last_ip', $this->ci->input->ip_address());
        $this->ci->db->set('last_login', date('Y-m-d H:i:s'));
        $this->ci->db->where($_id, $user_id);
        $this->ci->db->update($table);

        log_activity(
            'User Successfully Logged In [User Id: ' . $user_id . ', Is Staff Member: '
            . ($staff ? 'Yes' : 'No') . ', IP: ' . $this->ci->input->ip_address() . ']'
        );
    }

    /**
     * @param 'staff'|'client'|null $audience
     */
    protected function fail($message, $audience = null)
    {
        set_alert('danger', $message);

        if ($audience === 'staff') {
            redirect(admin_url('authentication'));
        }

        if ($audience === 'client') {
            redirect(site_url('authentication/login'));
        }

        redirect(site_url('authentication/login'));
    }
}
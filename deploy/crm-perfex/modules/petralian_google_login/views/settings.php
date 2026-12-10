<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-mt-0"><?= _l('petralian_google_login_settings'); ?></h4>
                        <?= form_open(admin_url(PETRALIAN_GOOGLE_LOGIN_MODULE . '/settings')); ?>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="petralian_google_login_enable_staff" id="pgl_staff" value="1"
                                <?= get_option('petralian_google_login_enable_staff') == '1' ? 'checked' : ''; ?>>
                            <label for="pgl_staff"><?= _l('petralian_google_login_enable_staff'); ?></label>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="petralian_google_login_enable_client" id="pgl_client" value="1"
                                <?= get_option('petralian_google_login_enable_client') == '1' ? 'checked' : ''; ?>>
                            <label for="pgl_client"><?= _l('petralian_google_login_enable_client'); ?></label>
                        </div>
                        <?= render_input(
                            'petralian_google_login_client_id',
                            'petralian_google_login_client_id',
                            get_option('petralian_google_login_client_id')
                        ); ?>
                        <?= render_input(
                            'petralian_google_login_client_secret',
                            'petralian_google_login_client_secret',
                            '',
                            'password',
                            ['placeholder' => $client_secret_placeholder, 'autocomplete' => 'off']
                        ); ?>
                        <p class="text-muted">
                            <?= _l('petralian_google_login_fallback_hint'); ?>
                        </p>
                        <p class="text-muted">
                            <?= _l('petralian_google_login_effective_client_id'); ?>
                            <code><?= html_escape(petralian_google_login_get_client_id()); ?></code>
                        </p>
                        <p class="text-muted">
                            <?= _l('petralian_google_login_redirect_uris'); ?><br>
                            <code><?= html_escape($redirect_uri); ?></code>
                        </p>
                        <button type="submit" class="btn btn-primary"><?= _l('submit'); ?></button>
                        <?= form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
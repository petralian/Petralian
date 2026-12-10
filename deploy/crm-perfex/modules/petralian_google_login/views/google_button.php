<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="petralian-google-login tw-mb-2">
    <a class="btn btn-default btn-block tw-flex tw-items-center tw-justify-center tw-gap-2"
        href="<?= html_escape($start_url); ?>">
        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.56 2.94-2.23 5.43-4.75 7.09l7.98 6.19C43.98 37.13 46.98 31.3 46.98 24.55z"/>
            <path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a24.04 24.04 0 0 0 0 21.56l7.98-6.19z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.98-6.19c-2.22 1.49-5.06 2.37-7.91 2.37-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        </svg>
        <?= _l('petralian_google_login_button'); ?>
    </a>
</div>
<div class="petralian-google-login-divider tw-text-center tw-my-4">
    <span class="tw-text-neutral-500 tw-text-sm"><?= _l('petralian_google_login_or_divider'); ?></span>
</div>
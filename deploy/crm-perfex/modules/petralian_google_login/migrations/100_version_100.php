<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Migration_Version_100 extends App_module_migration
{
    public function up()
    {
        require_once __DIR__ . '/../install.php';
        petralian_google_login_install_options();
    }
}
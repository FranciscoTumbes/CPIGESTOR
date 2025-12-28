<?php
/*
Plugin Name: Seguridad Login Francisco3 - v2 (Completa)3
Description: Bloquea por IP tras X intentos fallidos durante un periodo configurable. Registra intentos, lista IPs bloqueadas, exporta CSV y notifica por correo.
Version: 2.0.1
Author: Francisco
*/

if ( ! defined('ABSPATH') ) { exit; }

define('SLF_VERSION', '2.0.1');
define('SLF_DIR', plugin_dir_path(__FILE__));
define('SLF_URL', plugin_dir_url(__FILE__));

// Valores por defecto y activación
register_activation_hook(__FILE__, 'slf_activate_defaults');
function slf_activate_defaults(){
    require_once SLF_DIR . 'includes/installer.php';
    slf_installer_run();

    if ( get_option('slf_max_attempts') === false ) {
        update_option('slf_max_attempts', 3);
    }
    if ( get_option('slf_block_minutes') === false ) {
        update_option('slf_block_minutes', 60);
    }
    if ( get_option('slf_email_notify') === false ) {
        update_option('slf_email_notify', 1);
    }
}

// Cargas principales
require_once SLF_DIR . 'includes/functions.php';

// Admin
if ( is_admin() ) {
    require_once SLF_DIR . 'admin/class-admin.php';
}

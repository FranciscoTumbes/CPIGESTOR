<?php
/*
Plugin Name: Seguridad Login Francisco
Description: Bloquea por IP tras 3 intentos fallidos durante 1 hora. Registra intentos, lista IPs bloqueadas y permite desbloquear desde el admin (con CSS propio).
Version: 1.0.0
Author: Francisco
*/

if ( ! defined('ABSPATH') ) { exit; }

define('SLF_VERSION', '1.0.0');
define('SLF_DIR', plugin_dir_path(__FILE__));
define('SLF_URL', plugin_dir_url(__FILE__));

// Activación: crear tablas
register_activation_hook(__FILE__, 'slf_activate');
function slf_activate(){
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    $t_attempts = $wpdb->prefix . 'login_attempts';
    $t_blocked  = $wpdb->prefix . 'blocked_ips';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql1 = "CREATE TABLE IF NOT EXISTS $t_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip VARCHAR(100) NOT NULL,
        usuario VARCHAR(191) NULL,
        fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        estado VARCHAR(50) NOT NULL,
        PRIMARY KEY (id),
        KEY ip (ip),
        KEY fecha (fecha)
    ) $charset;";
    dbDelta($sql1);

    $sql2 = "CREATE TABLE IF NOT EXISTS $t_blocked (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip VARCHAR(100) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        motivo VARCHAR(191) DEFAULT '3 intentos fallidos',
        PRIMARY KEY (id),
        UNIQUE KEY ip_unique (ip),
        KEY expires_at (expires_at)
    ) $charset;";
    dbDelta($sql2);
}

// Hooks principales
require_once SLF_DIR . 'includes/functions.php';

// Admin
if ( is_admin() ) {
    require_once SLF_DIR . 'admin/class-admin.php';
}
<?php
if ( ! defined('ABSPATH') ) { exit; }
function slf_installer_run(){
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
        motivo VARCHAR(191) DEFAULT 'intentos fallidos',
        PRIMARY KEY (id),
        UNIQUE KEY ip_unique (ip),
        KEY expires_at (expires_at)
    ) $charset;";
    dbDelta($sql2);
}

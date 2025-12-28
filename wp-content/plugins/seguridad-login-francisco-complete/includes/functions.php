<?php
if ( ! defined('ABSPATH') ) { exit; }

/**
 * Helpers
 */
function slf_ip_key( $ip ) {
    return 'slf_login_' . md5($ip);
}

function slf_get_setting_max_attempts(){
    return intval( get_option('slf_max_attempts', 3) );
}
function slf_get_setting_block_minutes(){
    return intval( get_option('slf_block_minutes', 60) );
}
function slf_get_setting_email_notify(){
    return intval( get_option('slf_email_notify', 1) );
}

/**
 * Comprueba bloqueo antes de autenticar
 */
add_filter('authenticate', function( $user, $username, $password ){
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = slf_ip_key($ip);

    if ( get_transient($key . '_lock') ) {
        return new WP_Error('slf_bloqueado', __('Tu IP ha sido bloqueada temporalmente.', 'slf'));
    }

    global $wpdb;
    $t_blocked  = $wpdb->prefix . 'blocked_ips';
    $now = current_time('mysql');
    $row = $wpdb->get_row( $wpdb->prepare("SELECT * FROM $t_blocked WHERE ip=%s AND expires_at > %s", $ip, $now) );
    if ( $row ) {
        $ttl = max( 60, strtotime($row->expires_at) - current_time('timestamp') );
        set_transient($key . '_lock', true, $ttl);
        return new WP_Error('slf_bloqueado', __('Tu IP ha sido bloqueada temporalmente.', 'slf'));
    }
    return $user;
}, 30, 3);

/**
 * Registrar fallos y bloquear si supera el umbral configurado
 */
add_action('wp_login_failed', function( $username ){
    global $wpdb;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $t_attempts = $wpdb->prefix . 'login_attempts';
    $t_blocked  = $wpdb->prefix . 'blocked_ips';

    // Insert intento
    $wpdb->insert($t_attempts, [
        'ip'      => $ip,
        'usuario' => sanitize_text_field($username),
        'estado'  => 'fallido',
    ]);

    // Contador por transient
    $key = slf_ip_key($ip);
    $attempts = (int) get_transient($key);
    $attempts++;
    $max = slf_get_setting_max_attempts();
    $block_minutes = slf_get_setting_block_minutes();
    set_transient($key, $attempts, $block_minutes * 60);

    if ( $attempts >= $max ) {
        $expires_ts = current_time('timestamp') + ($block_minutes * 60);
        $expires_at = date_i18n('Y-m-d H:i:s', $expires_ts);

        // Insert/update bloqueo
        $existing = $wpdb->get_var( $wpdb->prepare("SELECT id FROM $t_blocked WHERE ip=%s", $ip) );
        if ( $existing ) {
            $wpdb->update($t_blocked, ['expires_at' => $expires_at], ['ip' => $ip]);
        } else {
            $wpdb->insert($t_blocked, ['ip' => $ip, 'expires_at' => $expires_at]);
        }

        set_transient($key . '_lock', true, ($block_minutes * 60));

        // registrar evento "bloqueado"
        $wpdb->insert($t_attempts, [
            'ip' => $ip,
            'usuario' => sanitize_text_field($username),
            'estado' => 'bloqueado',
        ]);

        // Notificar por correo si está activado
        if ( slf_get_setting_email_notify() ) {
            $admin_email = get_option('admin_email');
            $subject = '[ALERTA] IP bloqueada: ' . $ip;
            $message = sprintf("Se ha bloqueado la IP %s

Fecha: %s
Motivo: exceder intentos
URL: %s", $ip, current_time('mysql'), (isset($_SERVER['REQUEST_URI'])?$_SERVER['REQUEST_URI']:''));
            wp_mail($admin_email, $subject, $message);
        }

        delete_transient($key);
    }
});

/**
 * Limpiar transients al login exitoso
 */
add_action('wp_login', function( $user_login, $user ){
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = slf_ip_key($ip);
    delete_transient($key);
    delete_transient($key . '_lock');
}, 10, 2);

/**
 * Export CSV - intentos
 */
add_action('admin_post_slf_export_csv', function(){
    if ( ! current_user_can('manage_options') ) wp_die('No autorizado');
    global $wpdb;
    $t_attempts = $wpdb->prefix.'login_attempts';
    $rows = $wpdb->get_results("SELECT * FROM $t_attempts ORDER BY fecha DESC LIMIT 1000");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=slf_attempts_'.date('Ymd_His').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','ip','usuario','fecha','estado']);
    foreach($rows as $r) {
        fputcsv($out, [$r->id, $r->ip, $r->usuario, $r->fecha, $r->estado]);
    }
    fclose($out);
    exit;
});

/**
 * Export CSV - blocked IPs
 */
add_action('admin_post_slf_export_blocked_csv', function(){
    if ( ! current_user_can('manage_options') ) wp_die('No autorizado');
    global $wpdb;
    $t_blocked = $wpdb->prefix.'blocked_ips';
    $rows = $wpdb->get_results("SELECT * FROM $t_blocked ORDER BY expires_at DESC LIMIT 1000");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=slf_blocked_'.date('Ymd_His').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','ip','created_at','expires_at','motivo']);
    foreach($rows as $r) {
        fputcsv($out, [$r->id, $r->ip, $r->created_at, $r->expires_at, $r->motivo]);
    }
    fclose($out);
    exit;
});

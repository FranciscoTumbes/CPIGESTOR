<?php
if ( ! defined('ABSPATH') ) { exit; }

/**
 * Clave de transients por IP
 */
function slf_ip_key( $ip ) {
    return 'slf_login_' . md5($ip);
}

/**
 * Verificar si IP está bloqueada (transient o tabla)
 */
add_filter('authenticate', function( $user, $username, $password ){
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = slf_ip_key($ip);

    // Si transient está activo, bloquear
    if ( get_transient($key . '_lock') ) {
        return new WP_Error('slf_bloqueado', __('Tu IP ha sido bloqueada por intentos fallidos. Inténtalo más tarde.', 'slf'));
    }

    global $wpdb;
    $t_blocked  = $wpdb->prefix . 'blocked_ips';

    // Revisar si en la tabla sigue vigente el bloqueo
    $now = current_time('mysql');
    $row = $wpdb->get_row( $wpdb->prepare("SELECT * FROM $t_blocked WHERE ip=%s AND expires_at > %s", $ip, $now) );

    if ( $row ) {
        // Reforzar con transient para velocidad
        $ttl = max( 60, strtotime($row->expires_at) - current_time('timestamp') );
        set_transient($key . '_lock', true, $ttl);
        return new WP_Error('slf_bloqueado', __('Tu IP ha sido bloqueada por intentos fallidos. Inténtalo más tarde.', 'slf'));
    }

    return $user;
}, 30, 3);

/**
 * Registrar intento fallido y aplicar bloqueo a la tercera falla (1 hora)
 */
add_action('wp_login_failed', function( $username ){
    global $wpdb;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $t_attempts = $wpdb->prefix . 'login_attempts';
    $t_blocked  = $wpdb->prefix . 'blocked_ips';

    // Registrar intento fallido
    $wpdb->insert($t_attempts, [
        'ip'      => $ip,
        'usuario' => sanitize_text_field($username),
        'estado'  => 'fallido',
    ]);

    // Contador por transient
    $key = slf_ip_key($ip);
    $attempts = (int) get_transient($key);
    $attempts++;
    set_transient($key, $attempts, HOUR_IN_SECONDS);

    if ( $attempts >= 3 ) {
        $expires_ts = current_time('timestamp') + HOUR_IN_SECONDS;
        $expires_at = date_i18n('Y-m-d H:i:s', $expires_ts);

        // Insertar/actualizar bloqueo
        $existing = $wpdb->get_var( $wpdb->prepare("SELECT id FROM $t_blocked WHERE ip=%s", $ip) );
        if ( $existing ) {
            $wpdb->update($t_blocked, ['expires_at' => $expires_at], ['ip' => $ip]);
        } else {
            $wpdb->insert($t_blocked, ['ip' => $ip, 'expires_at' => $expires_at]);
        }

        // Set transient lock
        set_transient($key . '_lock', true, HOUR_IN_SECONDS);

        // Registrar evento "bloqueado"
        $wpdb->insert($t_attempts, [
            'ip'      => $ip,
            'usuario' => sanitize_text_field($username),
            'estado'  => 'bloqueado',
        ]);

        // Reiniciar contador
        delete_transient($key);
    }
});

/**
 * Al iniciar sesión correctamente, limpiar transients y opcionalmente desbloquear
 */
add_action('wp_login', function( $user_login, $user ){
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = slf_ip_key($ip);
    delete_transient($key);
    delete_transient($key . '_lock');
}, 10, 2);
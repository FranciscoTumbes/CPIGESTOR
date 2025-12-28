<?php
/*
Plugin Name: Seguridad Login Francisco
Description: Bloquea por IP tras 3 intentos fallidos durante 1 hora y registra intentos en la base de datos, con panel de administración.
Version: 1.2
Author: Francisco
*/

// Crear tabla al activar
register_activation_hook(__FILE__, 'seguridad_login_crear_tabla');
function seguridad_login_crear_tabla() {
    global $wpdb;
    $tabla = $wpdb->prefix . 'seguridad_login';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $tabla (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(50) NOT NULL,
        usuario VARCHAR(100) NULL,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
        estado VARCHAR(50) NOT NULL
    ) $charset;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Revisar si IP está bloqueada
add_filter('authenticate', 'seguridad_login_bloqueo_ip', 30, 3);
function seguridad_login_bloqueo_ip($user, $username, $password) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_key = 'login_attempts_' . md5($ip);

    if (get_transient($transient_key . '_lock')) {
        return new WP_Error('bloqueado', __('Tu IP ha sido bloqueada por 1 hora debido a intentos fallidos.'));
    }

    return $user;
}

// Registrar fallos
add_action('wp_login_failed', 'seguridad_login_registro');
function seguridad_login_registro($username) {
    global $wpdb;
    $ip = $_SERVER['REMOTE_ADDR'];
    $tabla = $wpdb->prefix . 'seguridad_login';
    $transient_key = 'login_attempts_' . md5($ip);

    // Guardar en tabla
    $wpdb->insert($tabla, [
        'ip' => $ip,
        'usuario' => $username,
        'estado' => 'fallido'
    ]);

    // Contar intentos
    $intentos = get_transient($transient_key);
    $intentos = $intentos ? $intentos + 1 : 1;
    set_transient($transient_key, $intentos, HOUR_IN_SECONDS);

    if ($intentos >= 3) {
        set_transient($transient_key . '_lock', true, HOUR_IN_SECONDS);
        $wpdb->insert($tabla, [
            'ip' => $ip,
            'usuario' => $username,
            'estado' => 'bloqueado'
        ]);
    }
}

// Limpiar si login correcto
add_action('wp_login', 'seguridad_login_exito', 10, 2);
function seguridad_login_exito($user_login, $user) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_key = 'login_attempts_' . md5($ip);

    delete_transient($transient_key);
    delete_transient($transient_key . '_lock');
}

// Incluir página admin
if (is_admin()) {
    require_once plugin_dir_path(__FILE__) . 'admin-page.php';
}

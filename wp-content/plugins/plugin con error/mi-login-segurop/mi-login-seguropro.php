<?php
/*
Plugin Name: Mi Login Seguro
Description: Reemplaza el login de WordPress por una página personalizada y bloquea accesos no autorizados.
Version: 2.0
Author: ChatGPT
*/

// Crear tabla al activar plugin
function mls_crear_tabla() {
    global $wpdb;
    $tabla = $wpdb->prefix . 'login_intentos';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $tabla (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        ip varchar(100) NOT NULL,
        pagina varchar(200) NOT NULL,
        fecha datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY (id)
    ) $charset;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'mls_crear_tabla');

// Guardar intento cuando se bloquea acceso
function mls_guardar_intento($pagina) {
    global $wpdb;
    $tabla = $wpdb->prefix . 'login_intentos';
    $ip = $_SERVER['REMOTE_ADDR'];
    $wpdb->insert($tabla, array(
        'ip' => $ip,
        'pagina' => $pagina
    ));
}

// Bloquear accesos no autorizados
function mls_bloquear_wp_login() {
    $solicitud = basename($_SERVER['REQUEST_URI']);
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    $permitido = strpos($referer, 'inicio') !== false;

    if ((strpos($_SERVER['REQUEST_URI'], 'wp-login.php') !== false || strpos($_SERVER['REQUEST_URI'], 'wp-admin') !== false) && !$permitido) {
        // Guardar en base de datos
        mls_guardar_intento($_SERVER['REQUEST_URI']);

        // Mostrar mensaje
        wp_die(
            '<h1>Área restringida</h1><p>Su IP está siendo registrada en la base de datos.</p>',
            'Acceso denegado',
            array('response' => 403)
        );
        exit;
    }
}
add_action('init', 'mls_bloquear_wp_login');

// Crear página de login elegante
function mls_crear_pagina_inicio() {
    $pagina = get_page_by_path('inicio');
    if (!$pagina) {
        $contenido = '<div class="mls-login">
            <h2>Bienvenido</h2>
            ' . wp_login_form(array('echo' => false)) . '
        </div>';
        wp_insert_post(array(
            'post_title'    => 'Inicio',
            'post_name'     => 'inicio',
            'post_content'  => $contenido,
            'post_status'   => 'publish',
            'post_type'     => 'page'
        ));
    }
}
register_activation_hook(__FILE__, 'mls_crear_pagina_inicio');

// CSS elegante para el login
function mls_estilos_login() {
    echo '<style>
        .mls-login { max-width:400px; margin:50px auto; padding:20px; border-radius:12px; background:#f5f5f5; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; }
        .mls-login h2 { margin-bottom:20px; color:#333; }
        .mls-login form { display:flex; flex-direction:column; gap:10px; }
        .mls-login input[type="text"], .mls-login input[type="password"] { padding:10px; border:1px solid #ccc; border-radius:6px; }
        .mls-login input[type="submit"] { background:#0073aa; color:#fff; padding:10px; border:none; border-radius:6px; cursor:pointer; transition:0.3s; }
        .mls-login input[type="submit"]:hover { background:#005f8d; }
    </style>';
}
add_action('wp_head', 'mls_estilos_login');

// Menú en el backend para ver intentos
function mls_menu_admin() {
    add_menu_page(
        'Intentos de Login',
        'Login Seguro',
        'manage_options',
        'mls-intentos',
        'mls_ver_intentos',
        'dashicons-shield',
        6
    );
}
add_action('admin_menu', 'mls_menu_admin');

// Mostrar lista de intentos en backend
function mls_ver_intentos() {
    global $wpdb;
    $tabla = $wpdb->prefix . 'login_intentos';
    $resultados = $wpdb->get_results("SELECT * FROM $tabla ORDER BY fecha DESC LIMIT 50");

    echo '<div class="wrap"><h1>Intentos de Acceso Bloqueados</h1>';
    echo '<table class="widefat fixed" cellspacing="0">
        <thead><tr><th>ID</th><th>IP</th><th>Página</th><th>Fecha</th></tr></thead><tbody>';
    foreach ($resultados as $fila) {
        echo "<tr><td>{$fila->id}</td><td>{$fila->ip}</td><td>{$fila->pagina}</td><td>{$fila->fecha}</td></tr>";
    }
    echo '</tbody></table></div>';
}
?>

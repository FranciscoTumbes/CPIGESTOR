<?php
/*
Plugin Name: Mi Login Seguro Configurable
Description: Reemplaza el login de WordPress por una página personalizada, bloquea accesos directos a wp-login.php y wp-admin, registra intentos en la base de datos y permite configurar colores y logo desde el admin.
Version: 3.0
Author: SeguridadPro
*/

// ============================
// Crear tabla al activar plugin
// ============================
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

// ============================
// Guardar intento cuando se bloquea acceso
// ============================
function mls_guardar_intento($pagina) {
    global $wpdb;
    $tabla = $wpdb->prefix . 'login_intentos';
    $ip = $_SERVER['REMOTE_ADDR'];
    $wpdb->insert($tabla, array(
        'ip' => $ip,
        'pagina' => $pagina
    ));
}

// ============================
// Bloquear accesos no autorizados
// ============================
function mls_bloquear_wp_login() {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $solicitud = basename($path);
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    $permitido = strpos($referer, 'inicio') !== false;

    if (( $solicitud === 'wp-login.php' || preg_match('#^/wp-admin/?#', $path) ) && !$permitido) {
        mls_guardar_intento($_SERVER['REQUEST_URI']);
        wp_die(
            '<h1>Área restringida</h1><p>Su IP está siendo registrada en la base de datos.</p>',
            'Acceso denegado',
            array('response' => 403)
        );
        exit;
    }
}
add_action('init', 'mls_bloquear_wp_login');

// ============================
// Crear página de login elegante
// ============================
function mls_crear_pagina_inicio() {
    $pagina = get_page_by_path('inicio');
    if (!$pagina) {
        $contenido = '[mls_login_form]';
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

// ============================
// Shortcode para formulario de login elegante
// ============================
function mls_login_form_shortcode() {
    ob_start(); ?>
    <div class="mls-login">
        <?php if ($logo = get_option('mls_logo')): ?>
            <img src="<?php echo esc_url($logo); ?>" style="max-width:150px; margin-bottom:20px;" />
        <?php endif; ?>
        <h2><?php echo esc_html(get_option('mls_titulo', 'Acceso Seguro')); ?></h2>
        <?php wp_login_form(); ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('mls_login_form', 'mls_login_form_shortcode');

// ============================
// CSS dinámico para el login
// ============================
function mls_estilos_login() {
    $color_principal = get_option('mls_color_principal', '#2a5298');
    $color_fondo = get_option('mls_color_fondo', '#1e3c72');
    echo '<style>
        body.page-id-' . get_queried_object_id() . ' {
            background: linear-gradient(135deg, ' . $color_fondo . ', ' . $color_principal . ');
            font-family: "Segoe UI", sans-serif;
        }
        .mls-login {
            max-width: 400px;
            margin: 80px auto;
            padding: 40px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
            text-align: center;
        }
        .mls-login h2 {
            margin-bottom: 20px;
            color: ' . $color_principal . ';
        }
        .mls-login input[type="text"], .mls-login input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .mls-login input[type="submit"] {
            background: ' . $color_principal . ';
            color: #fff;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }
        .mls-login input[type="submit"]:hover {
            background: ' . $color_fondo . ';
        }
    </style>';
}
add_action('wp_head', 'mls_estilos_login');

// ============================
// Menú en el backend
// ============================
function mls_menu_admin() {
    add_menu_page(
        'Login Seguro',
        'Login Seguro',
        'manage_options',
        'mls-intentos',
        'mls_ver_intentos',
        'dashicons-shield',
        6
    );
    add_submenu_page(
        'mls-intentos',
        'Configuración Login',
        'Configuración',
        'manage_options',
        'mls-config',
        'mls_config_page'
    );
}
add_action('admin_menu', 'mls_menu_admin');

// ============================
// Mostrar lista de intentos
// ============================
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

// ============================
// Página de configuración
// ============================
function mls_config_page() {
    if (isset($_POST['mls_guardar_config'])) {
        update_option('mls_color_principal', sanitize_hex_color($_POST['mls_color_principal']));
        update_option('mls_color_fondo', sanitize_hex_color($_POST['mls_color_fondo']));
        update_option('mls_titulo', sanitize_text_field($_POST['mls_titulo']));
        if (!empty($_POST['mls_logo'])) update_option('mls_logo', esc_url($_POST['mls_logo']));
        echo '<div class="updated"><p>Configuración guardada</p></div>';
    }

    $color_principal = get_option('mls_color_principal', '#2a5298');
    $color_fondo = get_option('mls_color_fondo', '#1e3c72');
    $titulo = get_option('mls_titulo', 'Acceso Seguro');
    $logo = get_option('mls_logo', '');

    echo '<div class="wrap"><h1>Configuración del Login Seguro</h1>
        <form method="post">
            <table class="form-table">
                <tr><th><label>Color Principal</label></th>
                <td><input type="text" name="mls_color_principal" value="' . esc_attr($color_principal) . '" class="color-picker" /></td></tr>
                <tr><th><label>Color Fondo</label></th>
                <td><input type="text" name="mls_color_fondo" value="' . esc_attr($color_fondo) . '" class="color-picker" /></td></tr>
                <tr><th><label>Título del Login</label></th>
                <td><input type="text" name="mls_titulo" value="' . esc_attr($titulo) . '" /></td></tr>
                <tr><th><label>Logo (URL)</label></th>
                <td><input type="text" name="mls_logo" value="' . esc_attr($logo) . '" size="50"/></td></tr>
            </table>
            <p><input type="submit" name="mls_guardar_config" class="button button-primary" value="Guardar cambios" /></p>
        </form></div>';
}

// ============================
// Cargar color picker en admin
// ============================
function mls_admin_scripts($hook) {
    if ($hook != 'toplevel_page_mls-intentos' && $hook != 'login-seguro_page_mls-config') return;
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('mls-color-picker', plugins_url('script.js', __FILE__), array('wp-color-picker'), false, true);
}
add_action('admin_enqueue_scripts', 'mls_admin_scripts');
?>

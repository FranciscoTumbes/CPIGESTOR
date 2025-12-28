<?php
/*
Plugin Name: Acceso Seguro Pro
Description: Cambia la URL de acceso al login y bloquea wp-login.php y wp-admin con registro de IPs. Permite configurar slug y apariencia desde el backend y exportar logs en CSV.
Version: 1.1
Author: ChatGPT
*/

if (!defined('ABSPATH')) exit;

// Crear tabla de logs al activar
register_activation_hook(__FILE__, function() {
    global $wpdb;
    $table = $wpdb->prefix . "acceso_seguro_logs";
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(50) NOT NULL,
        fecha DATETIME NOT NULL,
        uri TEXT
    ) $charset;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
});

// Menú en el backend
add_action('admin_menu', function() {
    add_options_page('Acceso Seguro', 'Acceso Seguro', 'manage_options', 'acceso-seguro', 'acceso_seguro_admin_page');
});

function acceso_seguro_admin_page() {
    if (isset($_POST['guardar_config'])) {
        update_option('acceso_seguro_slug', sanitize_text_field($_POST['slug']));
        update_option('acceso_seguro_msg', sanitize_textarea_field($_POST['mensaje']));
        echo '<div class="updated"><p>Configuración guardada</p></div>';
    }

    $slug = get_option('acceso_seguro_slug', 'inicio');
    $mensaje = get_option('acceso_seguro_msg', 'Área Restringida. Su IP será registrada.');

    echo '<div class="wrap"><h1>Acceso Seguro</h1>';
    echo '<form method="post">';
    echo '<h2>Configuración</h2>';
    echo '<p><label>Slug de acceso: <input type="text" name="slug" value="'.esc_attr($slug).'" /></label></p>';
    echo '<p><label>Mensaje de bloqueo:<br><textarea name="mensaje" rows="3" cols="50">'.esc_textarea($mensaje).'</textarea></label></p>';
    echo '<p><input type="submit" name="guardar_config" class="button-primary" value="Guardar"></p>';
    echo '</form>';

    echo '<h2>Registros</h2>';
    acceso_seguro_mostrar_logs();
    echo '</div>';
}

// Mostrar logs y exportar CSV
function acceso_seguro_mostrar_logs() {
    global $wpdb;
    $table = $wpdb->prefix . "acceso_seguro_logs";

    if (isset($_POST['exportar_csv'])) {
        $result = $wpdb->get_results("SELECT * FROM $table", ARRAY_A);
        if ($result) {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment;filename=logs_acceso_seguro.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, array_keys($result[0]));
            foreach ($result as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
            exit;
        }
    }

    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY fecha DESC LIMIT 50");
    if ($rows) {
        echo '<form method="post"><p><input type="submit" name="exportar_csv" class="button" value="Exportar CSV"></p></form>';
        echo '<table class="widefat"><thead><tr><th>ID</th><th>IP</th><th>Fecha</th><th>URI</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>'.$r->id.'</td><td>'.$r->ip.'</td><td>'.$r->fecha.'</td><td>'.$r->uri.'</td></tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p>No hay registros aún.</p>';
    }
}

// Bloqueo y redirección segura
add_action('init', 'acceso_seguro_bloquear_wp_login');
function acceso_seguro_bloquear_wp_login() {
    $slug = get_option('acceso_seguro_slug', 'inicio');
    $request = trim($_SERVER['REQUEST_URI'], '/');

    // Permitir slug secreto
    if (strpos($request, $slug) !== false) {
        return;
    }

    // Bloquear wp-login.php
    if (strpos($request, 'wp-login.php') !== false) {
        acceso_seguro_mostrar_bloqueo();
        exit;
    }

    // Bloquear wp-admin si no está logueado
    if (strpos($request, 'wp-admin') !== false && !is_user_logged_in()) {
        acceso_seguro_mostrar_bloqueo();
        exit;
    }
}

// Función de bloqueo
function acceso_seguro_mostrar_bloqueo() {
    global $wpdb;
    $table = $wpdb->prefix . "acceso_seguro_logs";
    $ip = $_SERVER['REMOTE_ADDR'];
    $uri = $_SERVER['REQUEST_URI'];
    $wpdb->insert($table, [
        'ip' => $ip,
        'fecha' => current_time('mysql'),
        'uri' => $uri
    ]);

    $mensaje = get_option('acceso_seguro_msg', 'Área Restringida. Su IP será registrada.');
    wp_die('<h2>Acceso Denegado</h2><p>'.$mensaje.'</p><p>IP: '.esc_html($ip).'</p>', 'Bloqueado', ['response' => 403]);
}
?>

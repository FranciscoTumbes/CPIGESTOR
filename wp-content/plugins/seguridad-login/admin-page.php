<?php
// Crear menú en admin
add_action('admin_menu', 'seguridad_login_menu');
function seguridad_login_menu() {
    add_menu_page(
        'Seguridad Login',
        '🔒 Seguridad Login',
        'manage_options',
        'seguridad-login',
        'seguridad_login_admin_page',
        'dashicons-shield',
        100
    );
}

// Mostrar registros
function seguridad_login_admin_page() {
    global $wpdb;
    $tabla = $wpdb->prefix . 'seguridad_login';
    $registros = $wpdb->get_results("SELECT * FROM $tabla ORDER BY fecha DESC LIMIT 50");

    echo "<div class='wrap'><h1>🔒 Seguridad Login</h1>";
    echo "<p>Últimos intentos de acceso (máx 50):</p>";
    echo "<table class='widefat striped'>";
    echo "<thead><tr><th>ID</th><th>IP</th><th>Usuario</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>";

    if ($registros) {
        foreach ($registros as $r) {
            echo "<tr>
                <td>{$r->id}</td>
                <td>{$r->ip}</td>
                <td>{$r->usuario}</td>
                <td>{$r->fecha}</td>
                <td>{$r->estado}</td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='5'>No hay registros</td></tr>";
    }

    echo "</tbody></table></div>";
}

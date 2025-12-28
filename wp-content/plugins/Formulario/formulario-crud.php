<?php
/*
Plugin Name: Formulario CRUD Personalizado
Description: Un plugin para manejar un formulario CRUD con estilo naranja y verde.
Version: 2.0
Author: Francisco
*/

// Crear la tabla en la activación del plugin
function crear_tabla_datos() {
    global $wpdb;
    $tabla_datos = $wpdb->prefix . 'datos';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $tabla_datos (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        codigo varchar(50) NOT NULL,
        nombre varchar(100) NOT NULL,
        telefono varchar(20) NOT NULL,
        correo varchar(100) NOT NULL,
        ciudad varchar(100) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'crear_tabla_datos');

// Mostrar el formulario y manejar el CRUD
function formulario_crud() {
    global $wpdb;
    $tabla_datos = $wpdb->prefix . 'datos';

    // Manejo de inserción, actualización y eliminación
    if ($_POST['accion'] === 'insertar') {
        $wpdb->insert($tabla_datos, array(
            'codigo' => sanitize_text_field($_POST['codigo']),
            'nombre' => sanitize_text_field($_POST['nombre']),
            'telefono' => sanitize_text_field($_POST['telefono']),
            'correo' => sanitize_email($_POST['correo']),
            'ciudad' => sanitize_text_field($_POST['ciudad']),
        ));
    } 
   elseif ($_POST['accion'] === 'actualizar') {
        $wpdb->update($tabla_datos, array(
            'codigo' => sanitize_text_field($_POST['codigo']),
            'nombre' => sanitize_text_field($_POST['nombre']),
            'telefono' => sanitize_text_field($_POST['telefono']),
            'correo' => sanitize_email($_POST['correo']),
            'ciudad' => sanitize_text_field($_POST['ciudad']),
        ), array('id' => intval($_POST['id'])));
    } 
    
    elseif ($_POST['accion'] === 'eliminar') {
        $wpdb->delete($tabla_datos, array('id' => intval($_POST['id'])));
    }

    // Obtener datos para mostrar
    $datos = $wpdb->get_results("SELECT * FROM $tabla_datos");

    // HTML del formulario y lista
    echo '<div style="background-color:#FFEFDB; padding:20px; border-radius:10px;">';
    echo '<h2 style="color:#E67E22;">Formulario Ingresos de Datos</h2>';
    echo '<form method="post">
        <input type="text" name="codigo" placeholder="Código" required><br>
        <input type="text" name="nombre" placeholder="Nombre" required><br>
        <input type="text" name="telefono" placeholder="Teléfono" required><br>
        <input type="email" name="correo" placeholder="Correo" required><br>
        <input type="text" name="ciudad" placeholder="Ciudad" required><br>
        <input type="hidden" name="accion" value="insertar">
        <button style="background-color:#27AE60; color:white; border:none; padding:10px; border-radius:5px;">Enviar</button>
    </form>';

    echo '<h3 style="color:#E67E22;">Datos Guardados</h3>';
    echo '<table style="width:100%; border-collapse:collapse; background-color:#FDEBD0;">
        <tr>
            <th>Código</th>
            <th>Nombre</th>
            <th>Teléfono</th>
            <th>Correo</th>
            <th>Ciudad</th>
            <th>Acciones</th>
        </tr>';
    foreach ($datos as $dato) {
        echo "<tr>
            <td>{$dato->codigo}</td>
            <td>{$dato->nombre}</td>
            <td>{$dato->telefono}</td>
            <td>{$dato->correo}</td>
            <td>{$dato->ciudad}</td>
            <td>
                <form method='post' style='display:inline;'>
                    <input type='hidden' name='id' value='{$dato->id}'>
                    <input type='hidden' name='accion' value='eliminar'>
                    <button style='background-color:#E74C3C; color:white; border:none; padding:5px;'>Eliminar</button>
                </form>
                <form method='post' style='display:inline;'>
                    <input type='hidden' name='id' value='{$dato->id}'>
                    <input type='hidden' name='accion' value='actualizar'>
                    <button style='background-color:#27AE60; color:white; border:none; padding:5px;'>Actualizar</button>
                </form>
            </td>
        </tr>";
    }
    echo '</table>';
    echo '</div>';
}
add_shortcode('formulario_crud', 'formulario_crud');

// Agregar estilos personalizados (opcional)
function agregar_estilos_personalizados() {
    echo '<style>
        input { margin:5px; padding:10px; border:1px solid #27AE60; border-radius:5px; }
        table, th, td { border:1px solid #E67E22; }
        th, td { padding:10px; }
    </style>';
}
add_action('wp_head', 'agregar_estilos_personalizados');
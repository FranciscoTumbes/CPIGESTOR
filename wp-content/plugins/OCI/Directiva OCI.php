<?php
/**
 * Plugin Name: Directiva de OCI
 * Description: Plugin para organizar la Ley 27444 en una base de datos con visualización y búsqueda inteligente.
 * Version: 3.2
 * Author: Francisco Sanjinez (celular 51968197821)
 */

// Evitar acceso directo
if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Crear la tabla en la base de datos al activar el plugin
function crear_tabla_OCI() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'OCI';
    $charset_collate = $wpdb->get_charset_collate();

    if ( $wpdb->get_var("SHOW TABLES LIKE '$tabla_nombre'") != $tabla_nombre ) {
        $sql = "CREATE TABLE $tabla_nombre (
            id INT NOT NULL AUTO_INCREMENT,
            articulo TEXT,
            item TEXT,
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
register_activation_hook( __FILE__, 'crear_tabla_OCI' );

// Shortcode para mostrar los datos en la página
function mostrar_datos_OCI() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'OCI';

    // Obtener los datos de la base de datos
    $resultados = $wpdb->get_results("SELECT * FROM $tabla_nombre");

    // HTML para la búsqueda y la tabla
    $html = '<div class="OCI-buscador">';
    $html .= '<input type="text" id="busqueda-OCI" placeholder="Buscar...">';
    $html .= '<table id="tabla-OCI">';
    $html .= '<thead><tr><th>Artículo</th><th>numero</th></tr></thead>';
    $html .= '<tbody>';
    foreach ($resultados as $fila) {
        $html .= "<tr>";
        $html .= "<td>{$fila->articulo}</td>";
        $html .= "<td>{$fila->item}</td>";
        $html .= "</tr>";
    }
    $html .= '</tbody></table>';
    $html .= '</div>';
    
    return $html;
}
add_shortcode( 'oci', 'mostrar_datos_OCI' );

// Estilos y scripts para la tabla y la búsqueda
function agregar_estilos_y_scripts_OCI() {
    echo '<style>
        .OCI-buscador {
            margin: 20px;
        }
        #busqueda-OCI {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
        }
        #tabla-OCI {
            width: 100%;
            border-collapse: collapse;
        }
        #tabla-OCI th {
            background-color:rgb(114, 17, 65); /* Naranja */
            color: #fff;
            padding: 10px;
        }
        #tabla-OCI td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        #tabla-OCI tr:nth-child(even) {
            background-color:rgb(237, 238, 232); /* Verde claro */
        }
        #tabla-OCI tr:hover {
            background-color:rgb(223, 235, 190); /* Verde más oscuro */
        }
    </style>';

    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const input = document.getElementById("busqueda-OCI");
            const table = document.getElementById("tabla-OCI").getElementsByTagName("tbody")[0];

            input.addEventListener("input", function() {
                const filter = input.value.toLowerCase();
                const rows = table.getElementsByTagName("tr");

                for (let i = 0; i < rows.length; i++) {
                    const cells = rows[i].getElementsByTagName("td");
                    let match = false;

                    for (let j = 0; j < cells.length; j++) {
                        if (cells[j].textContent.toLowerCase().includes(filter)) {
                            match = true;
                            break;
                        }
                    }

                    rows[i].style.display = match ? "" : "none";
                }
            });
        });
    </script>';
}
add_action( 'wp_head', 'agregar_estilos_y_scripts_OCI' );
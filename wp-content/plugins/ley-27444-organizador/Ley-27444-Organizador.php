<?php
/**
 * Plugin Name: Ley 27444 Organizador
 * Description: Plugin para organizar la Ley 27444 en una base de datos con visualización y búsqueda inteligente.
 * Version: 3.2
 * Author: Francisco Sanjinez (celular 51968197821)
 */

// Evitar acceso directo
if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Crear la tabla en la base de datos al activar el plugin
function crear_tabla_ley_27444() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_27444';
    $charset_collate = $wpdb->get_charset_collate();

    if ( $wpdb->get_var("SHOW TABLES LIKE '$tabla_nombre'") != $tabla_nombre ) {
        $sql = "CREATE TABLE $tabla_nombre (
            id INT NOT NULL AUTO_INCREMENT,
            item TEXT,
            articulo TEXT,
            ley VARCHAR(255),
            titulo VARCHAR(255),
            capitulo VARCHAR(255),
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
register_activation_hook( __FILE__, 'crear_tabla_ley_27444' );

// Shortcode para mostrar los datos en la página
function mostrar_datos_ley_27444() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_27444';

    // Obtener los datos de la base de datos
    $resultados = $wpdb->get_results("SELECT * FROM $tabla_nombre");

    // HTML para la búsqueda y la tabla
    $html = '<div class="ley-27444-buscador">';
    $html .= '<input type="text" id="busqueda-ley" placeholder="Buscar...">';
    $html .= '<table id="tabla-ley-27444">';
    $html .= '<thead><tr><th>Artículo</th><th>numero</th><th>Título</th><th>Capítulo</th></tr></thead>';
    $html .= '<tbody>';
    foreach ($resultados as $fila) {
        $html .= "<tr>";
        $html .= "<td>{$fila->articulo}</td>";
        $html .= "<td>{$fila->numero}</td>";
        $html .= "<td>{$fila->titulo}</td>";
        $html .= "<td>{$fila->capitulo}</td>";
        $html .= "</tr>";
    }
    $html .= '</tbody></table>';
    $html .= '</div>';
    
    return $html;
}
add_shortcode( 'ley_27444', 'mostrar_datos_ley_27444' );

// Estilos y scripts para la tabla y la búsqueda
function agregar_estilos_y_scripts_ley_27444() {
    echo '<style>
        .ley-27444-buscador {
            margin: 20px;
        }
        #busqueda-ley {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
        }
        #tabla-ley-27444 {
            width: 100%;
            border-collapse: collapse;
        }
        #tabla-ley-27444 th {
            background-color: #f39c12; /* Naranja */
            color: #fff;
            padding: 10px;
        }
        #tabla-ley-27444 td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        #tabla-ley-27444 tr:nth-child(even) {
            background-color: #ecf0f1; /* Verde claro */
        }
        #tabla-ley-27444 tr:hover {
            background-color: #dff0d8; /* Verde más oscuro */
        }
    </style>';

    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const input = document.getElementById("busqueda-ley");
            const table = document.getElementById("tabla-ley-27444").getElementsByTagName("tbody")[0];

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
add_action( 'wp_head', 'agregar_estilos_y_scripts_ley_27444' );

/* Función para insertar datos de ejemplo
function insertar_datos_ejemplo_ley_32069() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_32069';

    $wpdb->insert($tabla_nombre, [
        'ley' => 'Ley 27444',
        'titulo' => 'Título I',
        'capitulo' => 'Capítulo 1',
        'articulo' => 'Artículo 1',
    ]);

    $wpdb->insert($tabla_nombre, [
        'ley' => 'Ley 27444,
        'titulo' => 'Título II',
        'capitulo' => 'Capítulo 2',
        'articulo' => 'Artículo 2',
    ]);
}
register_activation_hook( __FILE__, 'insertar_datos_ejemplo_ley_27444' );*/
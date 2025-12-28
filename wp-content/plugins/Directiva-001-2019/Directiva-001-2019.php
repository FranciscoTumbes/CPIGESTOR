<?php
/**
 * Plugin Name: Directiva-001-2019 Organizador
 * Description: Plugin para organizar la Directiva_001_2019 en una base de datos con visualización y búsqueda inteligente.
 * Version: 1.1
 * Author: Francisco Sanjinez (celular 51968197821)
 */

// Evitar acceso directo
if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Crear la tabla en la base de datos al activar el plugin
function crear_tabla_Directiva_001_2019() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'Directiva_001_2019';
    $charset_collate = $wpdb->get_charset_collate();

    if ( $wpdb->get_var("SHOW TABLES LIKE '$tabla_nombre'") != $tabla_nombre ) {
        $sql = "CREATE TABLE $tabla_nombre (
            id INT NOT NULL AUTO_INCREMENT,
            capitulo VARCHAR(255),
            numero VARCHAR(255),
            articulo TEXT,
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
register_activation_hook( __FILE__, 'crear_tabla_Directiva_001_2019' );

// Shortcode para mostrar los datos en la página
function mostrar_datos_Directiva_001_2019() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'Directiva_001_2019';

    // Obtener los datos de la base de datos
    $resultados = $wpdb->get_results("SELECT * FROM $tabla_nombre");

    // HTML para la búsqueda y la tabla
    $html = '<div class="Directiva_001_2019-buscador">';
    $html .= '<input type="text" id="busqueda-ley" placeholder="Buscar...">';
    $html .= '<table id="tabla-Directiva_001_2019">';
    $html .= '<thead><tr><th>Artículo</th><th>numero</th><th>Título</th></tr></thead>';
    $html .= '<tbody>';
    foreach ($resultados as $fila) {
        $html .= "<tr>";
        $html .= "<td>{$fila->articulo}</td>";
        $html .= "<td>{$fila->numero}</td>";
        $html .= "<td>{$fila->capitulo}</td>";
        $html .= "</tr>";
    }
    $html .= '</tbody></table>';
    $html .= '</div>';
    
    return $html;
}
add_shortcode( 'Directiva_001_2019', 'mostrar_datos_Directiva_001_2019' );

// Estilos y scripts para la tabla y la búsqueda
function agregar_estilos_y_scripts_Directiva_001_2019() {
    echo '<style>
        .lDirectiva_001_2019-buscador {
            margin: 20px;
        }
        #busqueda-ley {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
        }
        #tabla-Directiva_001_2019 {
            width: 100%;
            border-collapse: collapse;
        }
        #tabla-Directiva_001_2019 th {
            background-color: #f39c12; /* Naranja */
            color: #fff;
            padding: 10px;
        }
        #tabla-Directiva_001_2019 td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        #tabla-Directiva_001_2019 tr:nth-child(even) {
            background-color: #ecf0f1; /* Verde claro */
        }
        #tabla-Directiva_001_2019 tr:hover {
            background-color: #dff0d8; /* Verde más oscuro */
        }
    </style>';

    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const input = document.getElementById("busqueda-ley");
            const table = document.getElementById("tabla-Directiva_001_2019").getElementsByTagName("tbody")[0];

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
add_action( 'wp_head', 'agregar_estilos_y_scripts_Directiva_001_2019' );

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
register_activation_hook( __FILE__, 'insertar_datos_ejemplo_Directiva_001_2019' );*/
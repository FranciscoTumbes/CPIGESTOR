<?php
/**
 * Plugin Name: Leyes Organizador
 * Description: Plugin para organizar la Leyes en una base de datos con visualización y búsqueda inteligente.
 * Version: 3.3
 * Author: Francisco Sanjinez (celular 51968197821)
 */

// Evitar acceso directo
if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Crear la tabla en la base de datos al activar el plugin
function crear_tabla_ley_32185() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_32185';
    $charset_collate = $wpdb->get_charset_collate();

    if ( $wpdb->get_var("SHOW TABLES LIKE '$tabla_nombre'") != $tabla_nombre ) {
        $sql = "CREATE TABLE $tabla_nombre (
            id INT NOT NULL AUTO_INCREMENT,
            articulo TEXT,
            item TEXT,
            capitulo VARCHAR(255),
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
register_activation_hook( __FILE__, 'crear_tabla_ley_32185' );

// Shortcode para mostrar los datos en la página
/*function mostrar_datos_ley_32185() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_32185';

    // Obtener los datos de la base de datos
    $resultados = $wpdb->get_results("SELECT * FROM $tabla_nombre");

    // HTML para la búsqueda y la tabla
    $html = '<div class="ley-32185-buscador">';
    $html .= '<input type="text" id="busqueda-ley" placeholder="Buscar...">';
    $html .= '<table id="tabla-ley-32185">';
    $html .= '<thead><tr><th>Artículo</th><th>numero</th><th>Capítulo</th></tr></thead>';
    $html .= '<tbody>';
    foreach ($resultados as $fila) {
        $html .= "<tr>";
        $html .= "<td>{$fila->articulo}</td>";
        $html .= "<td>{$fila->item}</td>";
        $html .= "<td>{$fila->capitulo}</td>";
        $html .= "</tr>";
    }
    $html .= '</tbody></table>';
    $html .= '</div>';
    
    return $html;
}*/
function mostrar_datos_ley_32185() {
    global $wpdb;

    $tabla_nombre = get_option('ley_32185_tabla', $wpdb->prefix . 'ley_32185');
    $campos = get_option('ley_32185_campos', ['articulo', 'item', 'capitulo']);

    // Verifica que los campos existan
    $campos_validos = array_filter($campos, fn($campo) => preg_match('/^[a-z_]+$/', $campo));
    if (empty($campos_validos)) return '<p>No hay campos seleccionados.</p>';

    $sql_campos = implode(", ", array_map('sanitize_sql_identifier', $campos_validos));
    $resultados = $wpdb->get_results("SELECT $sql_campos FROM $tabla_nombre");

    $html = '<div class="ley-32185-buscador">';
    $html .= '<input type="text" id="busqueda-ley" placeholder="Buscar...">';
    $html .= '<table id="tabla-ley-32185"><thead><tr>';

    foreach ($campos_validos as $campo) {
        $html .= "<th>" . ucfirst($campo) . "</th>";
    }

    $html .= '</tr></thead><tbody>';
    foreach ($resultados as $fila) {
        $html .= "<tr>";
        foreach ($campos_validos as $campo) {
            $html .= "<td>" . esc_html($fila->$campo) . "</td>";
        }
        $html .= "</tr>";
    }
    $html .= '</tbody></table></div>';

    return $html;
}
add_shortcode( 'ley_32185', 'mostrar_datos_ley_32185' );

// Estilos y scripts para la tabla y la búsqueda
function agregar_estilos_y_scripts_ley_32185() {
    echo '<style>
        .ley-32185-buscador {
            margin: 20px;
        }
        #busqueda-ley {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
        }
        #tabla-ley-32185 {
            width: 100%;
            border-collapse: collapse;
        }
        #tabla-ley-32185 th {
            background-color: #f39c12; /* Naranja */
            color: #fff;
            padding: 10px;
        }
        #tabla-ley-32185 td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        #tabla-ley-32185 tr:nth-child(even) {
            background-color: #ecf0f1; /* Verde claro */
        }
        #tabla-ley-32185 tr:hover {
            background-color: #dff0d8; /* Verde más oscuro */
        }
        .highlight {
        background-color: yellow;
        font-weight: bold;
        }

    </style>';

    /*echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const input = document.getElementById("busqueda-ley");
            const table = document.getElementById("tabla-ley-32185").getElementsByTagName("tbody")[0];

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
    </script>';*/
     echo '<script>
      document.addEventListener("DOMContentLoaded", function() {
    const input = document.getElementById("busqueda-ley");
    const table = document.getElementById("tabla-ley-32185").getElementsByTagName("tbody")[0];

    input.addEventListener("input", function() {
        const filter = input.value.toLowerCase();
        const rows = table.getElementsByTagName("tr");

        for (let i = 0; i < rows.length; i++) {
            const cells = rows[i].getElementsByTagName("td");
            let match = false;

            for (let j = 0; j < cells.length; j++) {
                let cellText = cells[j].textContent.toLowerCase();

                if (filter.length > 0 && cellText.includes(filter)) {
                    match = true;
                    let regex = new RegExp(filter, "gi");
                    let newContent = cells[j].textContent.replace(regex, function(matched) {
                        return `<span class="highlight">${matched}</span>`;
                    });
                    cells[j].innerHTML = newContent;
                } else {
                    cells[j].innerHTML = cells[j].textContent; // Restaurar contenido original
                }
            }

            // Si el buscador está vacío, mostrar todas las filas
            rows[i].style.display = filter.length > 0 ? (match ? "" : "none") : "";
        }
    });
});

    </script>';
}
add_action( 'wp_head', 'agregar_estilos_y_scripts_ley_32185' );

/* Función para insertar datos de ejemplo
function insertar_datos_ejemplo_ley_32069() {
    global $wpdb;
    $tabla_nombre = $wpdb->prefix . 'ley_32069';

    $wpdb->insert($tabla_nombre, [
        'ley' => 'Ley 32185',
        'titulo' => 'Título I',
        'capitulo' => 'Capítulo 1',
        'articulo' => 'Artículo 1',
    ]);

    $wpdb->insert($tabla_nombre, [
        'ley' => 'Ley 32185,
        'titulo' => 'Título II',
        'capitulo' => 'Capítulo 2',
        'articulo' => 'Artículo 2',
    ]);
}
register_activation_hook( __FILE__, 'insertar_datos_ejemplo_ley_32185' );*/
// Agrega página de configuración al menú de administración
add_action('admin_menu', function () {
    add_menu_page(
        'Configuración Ley 32185',
        'Ley 32185 Config',
        'manage_options',
        'ley_32185_config',
        'formulario_config_ley_32185',
        'dashicons-edit',
        80
    );
});

// Muestra formulario y guarda opciones
function formulario_config_ley_32185() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['tabla']) && isset($_POST['campos'])) {
        update_option('ley_32185_tabla', sanitize_text_field($_POST['tabla']));
        update_option('ley_32185_campos', array_map('sanitize_text_field', $_POST['campos']));
        echo '<div class="updated"><p>Configuración guardada correctamente.</p></div>';
    }

    $tabla = get_option('ley_32185_tabla', 'wp_ley_32185');
    $campos = get_option('ley_32185_campos', ['articulo', 'item', 'capitulo']);

    ?>
    <div class="wrap">
        <h2>Configuración del Plugin Ley 32185</h2>
        <form method="post">
            <table class="form-table">
                <tr>
                    <th><label for="tabla">Nombre de la tabla</label></th>
                    <td><input type="text" name="tabla" id="tabla" value="<?php echo esc_attr($tabla); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>Campos a mostrar</label></th>
                    <td>
                        <?php
                        $todos_los_campos = ['articulo', 'item', 'capitulo', 'titulo', 'descripcion', 'ley']; // puedes ajustar
                        foreach ($todos_los_campos as $campo) {
                            echo '<label><input type="checkbox" name="campos[]" value="' . $campo . '" ' .
                                (in_array($campo, $campos) ? 'checked' : '') . '> ' . ucfirst($campo) . '</label><br>';
                        }
                        ?>
                    </td>
                </tr>
            </table>
            <p><input type="submit" value="Guardar configuración" class="button button-primary"></p>
        </form>
    </div>
    <?php
}

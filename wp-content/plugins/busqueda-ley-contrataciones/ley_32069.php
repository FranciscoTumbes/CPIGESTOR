<?php
/*
Plugin Name: Búsqueda Ley de Contrataciones
Description: Muestra todos los artículos de la Ley General de Contrataciones y permite buscar por palabra clave.
Version: 1.3
Author: OpenAI
*/

function blcp_busqueda_shortcode() {
    ob_start();
    ?>
    <style>
        .blcp-form input[type="text"] {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 16px;
        }
        .blcp-form button {
            margin-top: 10px;
            padding: 8px 16px;
            background-color: #0073aa;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .blcp-form button:hover {
            background-color: #005177;
        }
        .blcp-result-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            font-size: 15px;
        }
        .blcp-result-table th, .blcp-result-table td {
            border: 1px solid #ddd;
            padding: 10px;
            vertical-align: top;
        }
        .blcp-result-table th {
            background-color: #f7f7f7;
            text-align: left;
        }
        .blcp-highlight {
            background-color: yellow;
            font-weight: bold;
        }
    </style>

    <form class="blcp-form" method="get" action="">
        <input type="text" name="blcp_q" placeholder="Buscar palabra clave..." value="<?php echo esc_attr($_GET['blcp_q'] ?? ''); ?>" />
        <button type="submit">Buscar</button>
    </form>

    <?php
    global $wpdb;
    $q = isset($_GET['blcp_q']) ? sanitize_text_field($_GET['blcp_q']) : '';
    $table = $wpdb->prefix . 'ley_articulos';

    if ($q) {
        $like = '%' . $wpdb->esc_like($q) . '%';
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT numero_articulo, titulo_articulo, contenido, titulo_ley, capitulo 
            FROM $table
            WHERE contenido LIKE %s OR titulo_articulo LIKE %s OR capitulo LIKE %s OR titulo_ley LIKE %s
            ORDER BY id ASC
            LIMIT 100
        ", $like, $like, $like, $like));
    } else {
        $results = $wpdb->get_results("SELECT numero_articulo, titulo_articulo, contenido, titulo_ley, capitulo FROM $table ORDER BY id ASC LIMIT 100");
    }

    echo '<table class="blcp-result-table">';
    echo '<thead><tr>
            <th>Artículo</th>
            <th>Contenido</th>
            <th>Título</th>
            <th>Capítulo</th>
          </tr></thead><tbody>';

    if ($results) {
        foreach ($results as $row) {
            $contenido = $q ? preg_replace('/(' . preg_quote($q, '/') . ')/i', '<span class="blcp-highlight">$1</span>', $row->contenido) : $row->contenido;
            echo '<tr>';
            echo '<td><strong>' . esc_html($row->numero_articulo) . '</strong><br>' . esc_html($row->titulo_articulo) . '</td>';
            echo '<td>' . $contenido . '</td>';
            echo '<td>' . esc_html($row->titulo_ley) . '</td>';
            echo '<td>' . esc_html($row->capitulo) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="4">No se encontraron resultados.</td></tr>';
    }

    echo '</tbody></table>';

    return ob_get_clean();
}
add_shortcode('buscar_ley', 'blcp_busqueda_shortcode');

// Crear tabla al activar el plugin
function blcp_crear_tabla_ley_articulos() {
    global $wpdb;
    $table = $wpdb->prefix . 'ley_articulos';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "
    CREATE TABLE IF NOT EXISTS $table (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        numero_articulo VARCHAR(20) NOT NULL,
        titulo_articulo TEXT,
        contenido LONGTEXT NOT NULL,
        titulo_ley VARCHAR(255),
        capitulo VARCHAR(255),
        PRIMARY KEY (id),
        FULLTEXT KEY ft_busqueda (titulo_articulo, contenido, titulo_ley, capitulo)
    ) $charset_collate;
    ";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'blcp_crear_tabla_ley_articulos');

// Crear página automáticamente
function blcp_crear_pagina_busqueda() {
    $slug = 'busqueda-ley-contrataciones';
    if (!get_page_by_path($slug)) {
        wp_insert_post([
            'post_title'   => 'Buscador Ley de Contrataciones',
            'post_name'    => $slug,
            'post_content' => '[buscar_ley]',
            'post_status'  => 'publish',
            'post_type'    => 'page'
        ]);
    }
}
register_activation_hook(__FILE__, 'blcp_crear_pagina_busqueda');

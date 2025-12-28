<?php
/*
Plugin Name: Búsqueda Ley de Contrataciones con Filtros
Description: Buscador avanzado con filtros por texto, título y capítulo.
Version: 1.5
Author: OpenAI
*/

function blcpf_busqueda_shortcode() {
    ob_start();
    global $wpdb;

    $q = isset($_GET['blcp_q']) ? sanitize_text_field($_GET['blcp_q']) : '';
    $titulo_filter = isset($_GET['blcp_titulo']) ? sanitize_text_field($_GET['blcp_titulo']) : '';
    $capitulo_filter = isset($_GET['blcp_capitulo']) ? sanitize_text_field($_GET['blcp_capitulo']) : '';
    $page = isset($_GET['blcp_page']) ? max(1, intval($_GET['blcp_page'])) : 1;
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    $table = $wpdb->prefix . 'ley_articulos';

    // Obtener opciones únicas
    $titulos = $wpdb->get_col("SELECT DISTINCT titulo_ley FROM $table WHERE titulo_ley IS NOT NULL AND titulo_ley != '' ORDER BY titulo_ley ASC");
    $capitulos = $wpdb->get_col("SELECT DISTINCT capitulo FROM $table WHERE capitulo IS NOT NULL AND capitulo != '' ORDER BY capitulo ASC");

    ?>
    <style>
        .blcp-form select, .blcp-form input[type="text"] {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 15px;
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
        }
        .blcp-result-table th {
            background-color: #f1f1f1;
        }
        .blcp-highlight {
            background-color: yellow;
            font-weight: bold;
        }
        .blcp-pagination {
            margin-top: 20px;
            text-align: center;
        }
        .blcp-pagination a {
            margin: 0 5px;
            padding: 6px 12px;
            background: #eee;
            color: #000;
            text-decoration: none;
            border-radius: 4px;
        }
        .blcp-pagination a.current {
            background: #0073aa;
            color: #fff;
        }
    </style>

    <form class="blcp-form" method="get" action="">
        <input type="text" name="blcp_q" placeholder="Buscar por palabra clave..." value="<?php echo esc_attr($q); ?>" />

        <label for="blcp_titulo">Filtrar por Título:</label>
        <select name="blcp_titulo">
            <option value="">-- Todos --</option>
            <?php foreach ($titulos as $titulo) : ?>
                <option value="<?php echo esc_attr($titulo); ?>" <?php selected($titulo_filter, $titulo); ?>><?php echo esc_html($titulo); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="blcp_capitulo">Filtrar por Capítulo:</label>
        <select name="blcp_capitulo">
            <option value="">-- Todos --</option>
            <?php foreach ($capitulos as $capitulo) : ?>
                <option value="<?php echo esc_attr($capitulo); ?>" <?php selected($capitulo_filter, $capitulo); ?>><?php echo esc_html($capitulo); ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Buscar</button>
    </form>

    <?php
    // Construir cláusula WHERE
    $where = "WHERE 1=1";
    $params = [];

    if ($q) {
        $like = '%' . $wpdb->esc_like($q) . '%';
        $where .= " AND (contenido LIKE %s OR titulo_articulo LIKE %s OR capitulo LIKE %s OR titulo_ley LIKE %s)";
        array_push($params, $like, $like, $like, $like);
    }
    if ($titulo_filter) {
        $where .= " AND titulo_ley = %s";
        $params[] = $titulo_filter;
    }
    if ($capitulo_filter) {
        $where .= " AND capitulo = %s";
        $params[] = $capitulo_filter;
    }

    $total = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table $where", ...$params));
    $results = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table $where ORDER BY id ASC LIMIT %d OFFSET %d", ...array_merge($params, [$per_page, $offset])));

    // Mostrar resultados
    echo '<table class="blcp-result-table">';
    echo '<thead><tr><th>Artículo</th><th>Contenido</th><th>Título</th><th>Capítulo</th></tr></thead><tbody>';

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

    // Paginación
    $total_pages = ceil($total / $per_page);
    if ($total_pages > 1) {
        echo '<div class="blcp-pagination">';
        for ($i = 1; $i <= $total_pages; $i++) {
            $url = add_query_arg(array_merge($_GET, ['blcp_page' => $i]));
            $class = ($i == $page) ? 'current' : '';
            echo "<a href='" . esc_url($url) . "' class='$class'>$i</a>";
        }
        echo '</div>';
    }

    return ob_get_clean();
}
add_shortcode('buscar_ley', 'blcpf_busqueda_shortcode');

// Crear tabla
function blcpf_crear_tabla() {
    global $wpdb;
    $table = $wpdb->prefix . 'ley_articulos';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        numero_articulo VARCHAR(20) NOT NULL,
        titulo_articulo TEXT,
        contenido LONGTEXT NOT NULL,
        titulo_ley VARCHAR(255),
        capitulo VARCHAR(255),
        PRIMARY KEY (id),
        FULLTEXT KEY ft_busqueda (titulo_articulo, contenido, titulo_ley, capitulo)
    ) $charset_collate;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'blcpf_crear_tabla');

// Crear página
function blcpf_crear_pagina() {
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
register_activation_hook(__FILE__, 'blcpf_crear_pagina');
?>

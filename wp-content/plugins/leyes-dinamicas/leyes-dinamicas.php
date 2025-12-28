<?php
/**
 * Plugin Name: Leyes Dinámicas
 * Description: Plugin para crear, configurar y mostrar múltiples tablas de leyes con shortcodes únicos, búsqueda y administración de campos visibles.
 * Version: 1.2
 * Author: Francisco Sanjinez
 */

// Menú admin
add_action('admin_menu', function () {
    add_menu_page(
        'Gestor de Tablas de Leyes',
        'Leyes Dinámicas',
        'manage_options',
        'leyes_dinamicas_config',
        'formulario_gestor_tablas_leyes',
        'dashicons-list-view',
        80
    );
});

// Formulario para crear tablas y administrar campos visibles
function formulario_gestor_tablas_leyes() {
    global $wpdb;

    if (!current_user_can('manage_options')) return;

    // Crear nueva tabla
    if (isset($_POST['crear_tabla']) && !empty($_POST['tabla']) && !empty($_POST['campos'])) {
        $nombre_tabla = sanitize_title($_POST['tabla']);
        $campos_raw = explode("\n", $_POST['campos']);
        $campos = array_map('sanitize_title', array_filter(array_map('trim', $campos_raw)));
        $tabla_completa = $wpdb->prefix . $nombre_tabla;

        if ($wpdb->get_var("SHOW TABLES LIKE '$tabla_completa'") != $tabla_completa) {
            $sql = "CREATE TABLE $tabla_completa (id INT NOT NULL AUTO_INCREMENT, ";
            foreach ($campos as $campo) {
                $sql .= "`$campo` TEXT, ";
            }
            $sql .= "PRIMARY KEY (id)) " . $wpdb->get_charset_collate() . ";";
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);

            $todas = get_option('leyes_dinamicas_tablas', []);
            $todas[$nombre_tabla] = $campos;
            update_option('leyes_dinamicas_tablas', $todas);

            $visibles = get_option('leyes_dinamicas_campos_visibles', []);
            $visibles[$nombre_tabla] = $campos;
            update_option('leyes_dinamicas_campos_visibles', $visibles);

            echo '<div class="updated"><p>✅ Tabla creada y registrada: ' . esc_html($nombre_tabla) . '</p></div>';
        } else {
            echo '<div class="notice notice-warning"><p>⚠️ La tabla ya existe.</p></div>';
        }
    }

    // Guardar campos visibles
    if (isset($_POST['guardar_visibles']) && isset($_POST['visibles'])) {
        $visibles = array_map('array_map', array_fill(0, count($_POST['visibles']), 'sanitize_text_field'), $_POST['visibles']);
        update_option('leyes_dinamicas_campos_visibles', $visibles);
        echo '<div class="updated"><p>✅ Campos visibles actualizados.</p></div>';
    }

    $todas = get_option('leyes_dinamicas_tablas', []);
    $visibles = get_option('leyes_dinamicas_campos_visibles', []);

    ?>
    <div class="wrap">
        <h1>Crear Nueva Tabla de Ley</h1>
        <form method="post">
            <table class="form-table">
                <tr>
                    <th><label>Nombre único de la tabla (ej. ley_educacion)</label></th>
                    <td><input type="text" name="tabla" required class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>Campos (uno por línea)</label></th>
                    <td><textarea name="campos" rows="5" cols="40" placeholder="articulo\ntitulo\ndescripcion"></textarea></td>
                </tr>
            </table>
            <p><input type="submit" name="crear_tabla" class="button button-primary" value="Crear tabla y generar shortcode"></p>
        </form>

        <h2>📋 Tablas creadas</h2>
        <form method="post">
            <input type="hidden" name="guardar_visibles" value="1">
            <?php foreach ($todas as $nombre => $campos) : ?>
                <h3>🗂 <?php echo esc_html($nombre); ?> — Shortcode: <code>[ley_tabla_<?php echo esc_html($nombre); ?>]</code></h3>
                <p>Selecciona los campos visibles:</p>
                <?php foreach ($campos as $campo) : ?>
                    <label>
                        <input type="checkbox" name="visibles[<?php echo esc_attr($nombre); ?>][]" value="<?php echo esc_attr($campo); ?>"
                            <?php checked(in_array($campo, $visibles[$nombre] ?? $campos)); ?>>
                        <?php echo esc_html($campo); ?>
                    </label><br>
                <?php endforeach; ?>
                <hr>
            <?php endforeach; ?>
            <?php if (!empty($todas)) : ?>
                <p><input type="submit" class="button button-secondary" value="Guardar campos visibles"></p>
            <?php endif; ?>
        </form>
    </div>
    <?php
}

// Mostrar tablas en shortcodes
add_action('init', function () {
    global $wpdb;
    $tablas = get_option('leyes_dinamicas_tablas', []);
    $visibles = get_option('leyes_dinamicas_campos_visibles', []);

    foreach ($tablas as $nombre_tabla => $todos_campos) {
        $campos_a_mostrar = $visibles[$nombre_tabla] ?? $todos_campos;

        add_shortcode('ley_tabla_' . $nombre_tabla, function () use ($nombre_tabla, $campos_a_mostrar, $wpdb) {
            $tabla_completa = $wpdb->prefix . $nombre_tabla;
            if (empty($campos_a_mostrar)) return '<p>⚠️ No hay campos seleccionados para mostrar.</p>';

            $campos_sql = implode(", ", array_map(function($campo) {
                return "`" . sanitize_key($campo) . "`";
            }, $campos_a_mostrar));
            $resultados = $wpdb->get_results("SELECT $campos_sql FROM $tabla_completa");

            if (!$resultados) return "<p>⚠️ No hay datos registrados en la tabla.</p>";

            $html = '<div class="ley-32185-buscador">';
            $html .= '<input type="text" id="busqueda-ley" placeholder="Buscar...">';
            $html .= '<table id="tabla-ley-32185"><thead><tr>';
            foreach ($campos_a_mostrar as $campo) {
                $html .= "<th>" . esc_html(ucfirst($campo)) . "</th>";
            }
            $html .= '</tr></thead><tbody>';
            foreach ($resultados as $fila) {
                $html .= "<tr>";
                foreach ($campos_a_mostrar as $campo) {
                    $html .= "<td>" . esc_html($fila->$campo ?? '') . "</td>";
                }
                $html .= "</tr>";
            }
            $html .= '</tbody></table></div>';

            $html .= '<style>
                .ley-32185-buscador { margin: 20px 0; }
                #busqueda-ley { width: 100%; padding: 8px; margin-bottom: 10px; border: 1px solid #ccc; }
                #tabla-ley-32185 { width: 100%; border-collapse: collapse; }
                #tabla-ley-32185 th {
                    background-color: #f39c12;
                    color: #fff;
                    padding: 10px;
                }
                #tabla-ley-32185 td {
                    border: 1px solid #ddd;
                    padding: 10px;
                }
                #tabla-ley-32185 tr:nth-child(even) {
                    background-color: #f9f9f9;
                }
                #tabla-ley-32185 tr:hover {
                    background-color: #dff0d8;
                }
                .highlight {
                    background-color: yellow;
                    font-weight: bold;
                }
            </style>';

            $html .= '<script>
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
                                    cells[j].innerHTML = cells[j].textContent;
                                }
                            }
                            rows[i].style.display = filter.length > 0 ? (match ? "" : "none") : "";
                        }
                    });
                });
            </script>';

            return $html;
        });
    }
});
?>
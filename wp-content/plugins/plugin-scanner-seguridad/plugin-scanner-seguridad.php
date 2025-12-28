<?php
/*
Plugin Name: Scanner Seguridad
Description: Escanea plugins y temas en busca de código malicioso o sospechoso.
Version: 1.0
Author: Francisco Sanjinez
*/

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'scanner_seguridad_menu');
function scanner_seguridad_menu() {
    add_menu_page(
        'Scanner Seguridad',
        'Scanner Seguridad',
        'manage_options',
        'scanner-seguridad',
        'scanner_seguridad_page',
        'dashicons-shield-alt',
        100
    );
}

function scanner_seguridad_page() {
    echo '<div class="wrap"><h1>Scanner de Seguridad</h1>';
    if (isset($_POST['scan'])) {
        scanner_seguridad_scan();
    } else {
        echo '<form method="post"><input type="submit" name="scan" class="button button-primary" value="Escanear ahora"></form>';
    }
    echo '</div>';
}

function scanner_seguridad_scan() {
    $paths = [WP_PLUGIN_DIR, get_theme_root()];
    $patterns = [
        'eval\(',
        'base64_decode',
        'gzinflate',
        'shell_exec',
        'exec\(',
        'system\(',
        'passthru',
        'assert\('
    ];

    echo '<table class="widefat"><thead><tr><th>Archivo</th><th>Línea</th><th>Patrón</th><th>Fragmento</th></tr></thead><tbody>';
    foreach ($paths as $path) {
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
        foreach ($rii as $file) {
            if ($file->isDir()) continue;
            $content = file($file->getPathname());
            foreach ($content as $line_num => $line) {
                foreach ($patterns as $pattern) {
                    if (preg_match("/$pattern/i", $line)) {
                        echo '<tr>';
                        echo '<td>' . esc_html($file->getPathname()) . '</td>';
                        echo '<td>' . ($line_num + 1) . '</td>';
                        echo '<td>' . esc_html($pattern) . '</td>';
                        echo '<td><code>' . esc_html(trim($line)) . '</code></td>';
                        echo '</tr>';
                    }
                }
            }
        }
    }
    echo '</tbody></table>';
}
?>
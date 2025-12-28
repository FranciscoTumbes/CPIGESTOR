<?php
/**
 * Plugin Name: Buscador Inteligente
 * Plugin URI: https://tusitio.com
 * Description: Un buscador avanzado para WordPress con AJAX.
 * Version: 1.1
 * Author: Francisco Sanjinez
 * License: GPL2
 */

if (!defined('ABSPATH')) {
    exit; // Protección contra acceso directo.
}

// Registrar scripts
function bi_cargar_scripts() {
    wp_enqueue_style('bi-estilos', plugin_dir_url(__FILE__) . 'css/estilos.css');
    wp_enqueue_script('bi-script', plugin_dir_url(__FILE__) . 'js/buscador.js', array('jquery'), null, true);
    wp_localize_script('bi-script', 'bi_ajax', array('ajaxurl' => admin_url('admin-ajax.php')));
}
add_action('wp_enqueue_scripts', 'bi_cargar_scripts');

// Formulario de búsqueda
function bi_busqueda_formulario() {
    echo '<form id="bi-search-form">
            <input type="text" id="bi-search-input" placeholder="Buscar..." />
            <div id="bi-search-results"></div>
          </form>';
}
add_shortcode('buscador_inteligente', 'bi_busqueda_formulario');

// Procesar búsqueda con AJAX
function bi_busqueda_ajax() {
    $query = $_POST['query'];
    $search_query = new WP_Query([
        's' => $query,
        'post_type' => 'post',
        'posts_per_page' => 5
    ]);

    if ($search_query->have_posts()) {
        while ($search_query->have_posts()) {
            $search_query->the_post();
            $title = get_the_title();
            $highlighted_title = preg_replace("/($query)/i", "<span class='highlight'>$1</span>", $title);
            echo '<div><a href="' . get_permalink() . '">' . $highlighted_title . '</a></div>';
        }
    } else {
        echo '<p>No se encontraron resultados.</p>';
    }
    wp_die();
}
add_action('wp_ajax_bi_busqueda', 'bi_busqueda_ajax');
add_action('wp_ajax_nopriv_bi_busqueda', 'bi_busqueda_ajax');
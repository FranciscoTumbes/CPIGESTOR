<?php
/*
Plugin Name: WhatsApp Chatbot Pro
Description: Chatbot flotante configurable que recopila respuestas (abiertas/opcion), guarda en DB, exporta CSV y arma mensaje para WhatsApp con las respuestas.
Version: 1.0.0
Author: Francisco Sanjinez & ChatGPT
Text Domain: whatsapp-chatbot-pro
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define('WCP_DIR', plugin_dir_path(__FILE__));
define('WCP_URL', plugin_dir_url(__FILE__));
define('WCP_VER', '1.0.0');

require_once WCP_DIR . 'includes/db.php';
require_once WCP_DIR . 'includes/admin.php';
require_once WCP_DIR . 'includes/ajax.php';

add_action('wp_enqueue_scripts', function(){
    wp_enqueue_style('wcp-style', WCP_URL . 'assets/style.css', array(), WCP_VER);
    wp_enqueue_script('wcp-script', WCP_URL . 'assets/script.js', array('jquery'), WCP_VER, true);
    $settings = wcp_get_settings();
    $questions = wcp_get_questions();
    wp_localize_script('wcp-script', 'wcpData', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wcp_nonce'),
        'settings' => $settings,
        'questions' => $questions
    ));
});

register_activation_hook(__FILE__, 'wcp_activate');
function wcp_activate(){ wcp_create_tables(); }

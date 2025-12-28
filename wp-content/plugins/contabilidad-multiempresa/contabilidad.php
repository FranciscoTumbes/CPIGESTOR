<?php
/*
Plugin Name: Contabilidad Multiempresa
Description: Sistema contable multiempresa con módulos de mantenimiento, movimientos, reportes y configuración.
Version: 1.0
Author: Tu Nombre
*/

if ( ! defined( 'ABSPATH' ) ) exit;

// Definir constantes
define( 'CONTAB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CONTAB_URL', plugin_dir_url( __FILE__ ) );

// Cargar archivos necesarios
require_once CONTAB_DIR . 'includes/class-menu.php';
require_once CONTAB_DIR . 'includes/class-activator.php';

// Hooks de activación y desactivación
register_activation_hook( __FILE__, array( 'Contab_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Contab_Activator', 'deactivate' ) );

// Inicializar menú
add_action('admin_menu', array('Contab_Menu', 'init'));

<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Contab_Activator {
    public static function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $tabla_empresas = $wpdb->prefix . 'contab_empresas';
        $sql = "CREATE TABLE IF NOT EXISTS $tabla_empresas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(255) NOT NULL,
            ruc VARCHAR(20),
            direccion VARCHAR(255),
            telefono VARCHAR(50),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }

    public static function deactivate() {
        // Si deseas eliminar tablas al desactivar (opcional)
    }
}

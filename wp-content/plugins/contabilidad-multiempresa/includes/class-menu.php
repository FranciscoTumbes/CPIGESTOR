<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Contab_Menu {
    public static function init() {
        add_menu_page(
            'Contabilidad',
            'Contabilidad',
            'manage_options',
            'contab_dashboard',
            array(__CLASS__, 'dashboard_page'),
            'dashicons-chart-pie',
            3
        );

        add_submenu_page('contab_dashboard','Empresas','Empresas','manage_options','contab_empresas',array(__CLASS__,'empresas_page'));
        add_submenu_page('contab_dashboard','Mantenimiento','Mantenimiento','manage_options','contab_mantenimiento',array(__CLASS__,'mantenimiento_page'));
        add_submenu_page('contab_dashboard','Movimientos','Movimientos','manage_options','contab_movimientos',array(__CLASS__,'movimientos_page'));
        add_submenu_page('contab_dashboard','Reportes','Reportes','manage_options','contab_reportes',array(__CLASS__,'reportes_page'));
        add_submenu_page('contab_dashboard','Configuración','Configuración','manage_options','contab_configuracion',array(__CLASS__,'configuracion_page'));
    }

    public static function dashboard_page() {
        include CONTAB_DIR . 'templates/dashboard.php';
    }

    public static function empresas_page() {
        include CONTAB_DIR . 'templates/empresa-list.php';
    }

    public static function mantenimiento_page() {
        echo "<h1>Mantenimiento</h1><p>Aquí irá el mantenimiento de plan de cuentas, productos, clientes, proveedores.</p>";
    }

    public static function movimientos_page() {
        echo "<h1>Movimientos</h1><p>Aquí se manejará facturación, asientos y cierres.</p>";
    }

    public static function reportes_page() {
        echo "<h1>Reportes</h1><p>Aquí se generarán reportes contables.</p>";
    }

    public static function configuracion_page() {
        echo "<h1>Configuración</h1><p>Parámetros del sistema.</p>";
    }
}

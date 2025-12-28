<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;
function wcp_table($name){ global $wpdb; return $wpdb->prefix . 'wcp_' . $name; }

function wcp_create_tables(){
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();

    $sql_q = "CREATE TABLE " . wcp_table('questions') . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        position INT NOT NULL DEFAULT 0,
        type VARCHAR(20) NOT NULL DEFAULT 'open',
        label VARCHAR(255) NOT NULL,
        choices TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;";

    $sql_r = "CREATE TABLE " . wcp_table('responses') . " (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id VARCHAR(191) NOT NULL,
        question_id BIGINT UNSIGNED NOT NULL,
        answer TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;";

    dbDelta($sql_q);
    dbDelta($sql_r);
}

function wcp_get_questions(){
    global $wpdb;
    $rows = $wpdb->get_results("SELECT * FROM " . wcp_table('questions') . " ORDER BY position ASC, id ASC");
    $out = array();
    foreach($rows as $r){
        $choices = json_decode($r->choices, true);
        $out[] = array('id'=>intval($r->id),'label'=>$r->label,'type'=>$r->type,'choices'=>$choices?:array());
    }
    return $out;
}

function wcp_get_settings(){
    $defaults = array(
        'numero'=>'',
        'mensaje'=>'Hola, me interesa más información.',
        'auto_open'=>'1',
        'titulo'=>'Asistente Virtual',
        'color'=>'#25D366',
        'position'=>'right'
    );
    $opts = get_option('wcp_settings', array());
    return wp_parse_args($opts, $defaults);
}

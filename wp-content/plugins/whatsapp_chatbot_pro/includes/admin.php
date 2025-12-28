<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_action('admin_menu', 'wcp_admin_menu');
function wcp_admin_menu(){ add_menu_page('WhatsApp Chatbot Pro','WChatbot Pro','manage_options','wcp_main','wcp_admin_page','dashicons-format-chat',60); }

add_action('admin_post_wcp_save_question','wcp_save_question');
add_action('admin_post_wcp_delete_question','wcp_delete_question');
add_action('admin_post_wcp_save_settings','wcp_save_settings');

function wcp_save_settings(){
    if (!current_user_can('manage_options') || !check_admin_referer('wcp_save_settings')) wp_die('No autorizado');
    $s = array();
    $s['numero'] = sanitize_text_field($_POST['numero'] ?? '');
    $s['mensaje'] = sanitize_text_field($_POST['mensaje'] ?? '');
    $s['auto_open'] = isset($_POST['auto_open']) ? '1' : '0';
    $s['titulo'] = sanitize_text_field($_POST['titulo'] ?? 'Asistente Virtual');
    $s['color'] = sanitize_text_field($_POST['color'] ?? '#25D366');
    $s['position'] = sanitize_text_field($_POST['position'] ?? 'right');
    update_option('wcp_settings', $s);
    wp_redirect(add_query_arg('saved','1', admin_url('admin.php?page=wcp_main')));
    exit;
}

function wcp_save_question(){
    if (!current_user_can('manage_options') || !check_admin_referer('wcp_save_question')) wp_die('No autorizado');
    global $wpdb;
    $label = sanitize_text_field($_POST['label'] ?? '');
    $type = sanitize_text_field($_POST['type'] ?? 'open');
    $choices = null;
    if ($type === 'choice' && !empty($_POST['choices'])){
        $raw = explode("\n", trim($_POST['choices']));
        $arr = array();
        foreach($raw as $c){ $c = trim($c); if($c !== '') $arr[] = $c; }
        $choices = wp_json_encode($arr);
    }
    $wpdb->insert(wcp_table('questions'), array('position'=>0,'type'=>$type,'label'=>$label,'choices'=>$choices));
    wp_redirect(add_query_arg('qadd','1', admin_url('admin.php?page=wcp_main')));
    exit;
}

function wcp_delete_question(){
    if (!current_user_can('manage_options') || !check_admin_referer('wcp_delete_question')) wp_die('No autorizado');
    global $wpdb;
    $id = intval($_GET['id'] ?? 0);
    if ($id) $wpdb->delete(wcp_table('questions'), array('id'=>$id));
    wp_redirect(add_query_arg('qdel','1', admin_url('admin.php?page=wcp_main')));
    exit;
}

function wcp_admin_page(){
    if (!current_user_can('manage_options')) wp_die('No autorizado');
    global $wpdb;
    $settings = wcp_get_settings();
    $questions = $wpdb->get_results("SELECT * FROM " . wcp_table('questions') . " ORDER BY position ASC, id ASC", ARRAY_A);

    if (isset($_GET['export']) && check_admin_referer('wcp_export')){
        $rows = $wpdb->get_results("SELECT r.session_id, r.question_id, q.label, r.answer, r.created_at FROM " . wcp_table('responses') . " r LEFT JOIN " . wcp_table('questions') . " q ON q.id=r.question_id ORDER BY r.created_at ASC", ARRAY_A);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=wcp_responses.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('session_id','question_id','question','answer','created_at'));
        foreach($rows as $r) fputcsv($out, $r);
        fclose($out);
        exit;
    }

    ?>
    <div class="wrap">
        <h1>WhatsApp Chatbot Pro - Configuración</h1>
        <?php if(isset($_GET['saved'])) echo "<div class='updated'><p>Configuración guardada.</p></div>"; ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('wcp_save_settings'); ?>
            <input type="hidden" name="action" value="wcp_save_settings">
            <table class="form-table">
                <tr><th>Número (sin +)</th><td><input type="text" name="numero" value="<?php echo esc_attr($settings['numero']); ?>" style="width:300px;"></td></tr>
                <tr><th>Mensaje por defecto</th><td><input type="text" name="mensaje" value="<?php echo esc_attr($settings['mensaje']); ?>" style="width:400px;"></td></tr>
                <tr><th>Abrir automáticamente</th><td><label><input type="checkbox" name="auto_open" <?php checked($settings['auto_open'],'1'); ?>> Sí</label></td></tr>
                <tr><th>Título</th><td><input type="text" name="titulo" value="<?php echo esc_attr($settings['titulo']); ?>" style="width:300px;"></td></tr>
                <tr><th>Color</th><td><input type="text" name="color" value="<?php echo esc_attr($settings['color']); ?>" style="width:120px;"></td></tr>
                <tr><th>Posición</th><td><select name="position"><option value="right" <?php selected($settings['position'],'right'); ?>>Derecha</option><option value="left" <?php selected($settings['position'],'left'); ?>>Izquierda</option></select></td></tr>
            </table>
            <p><button class="button button-primary" type="submit">Guardar configuración</button></p>
        </form>

        <h2>Añadir pregunta</h2>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('wcp_save_question'); ?>
            <input type="hidden" name="action" value="wcp_save_question">
            <table class="form-table">
                <tr><th>Etiqueta</th><td><input type="text" name="label" style="width:60%;"></td></tr>
                <tr><th>Tipo</th><td><select name="type"><option value="open">Abierta</option><option value="choice">Opción</option></select></td></tr>
                <tr><th>Opciones (una por línea)</th><td><textarea name="choices" rows="4" cols="50" placeholder="Opción A\nOpción B"></textarea></td></tr>
            </table>
            <p><button class="button" type="submit">Agregar pregunta</button></p>
        </form>

        <h2>Preguntas existentes</h2>
        <table class="widefat"><thead><tr><th>ID</th><th>Pos</th><th>Tipo</th><th>Etiqueta</th><th>Acciones</th></tr></thead><tbody>
        <?php foreach($questions as $q){ ?>
            <tr><td><?php echo intval($q['id']); ?></td><td><?php echo intval($q['position']); ?></td><td><?php echo esc_html($q['type']); ?></td><td><?php echo esc_html($q['label']); ?></td><td><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=wcp_delete_question&id='.$q['id']),'wcp_delete_question'); ?>" onclick="return confirm('Eliminar?')">Eliminar</a></td></tr>
        <?php } ?>
        </tbody></table>

        <h2>Exportar respuestas</h2>
        <p><a class="button" href="<?php echo wp_nonce_url(admin_url('admin.php?page=wcp_main&export=1'),'wcp_export'); ?>">Exportar CSV</a></p>
    </div>
    <?php
}

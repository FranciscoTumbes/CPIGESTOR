<?php
if ( ! defined('ABSPATH') ) { exit; }

class SLF_Admin {
    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('admin_post_slf_unlock_ip', [$this, 'unlock_ip']);
    }

    public function menu(){
        add_menu_page(
            __('Seguridad Login', 'slf'),
            '🔒 Seguridad Login',
            'manage_options',
            'slf-dashboard',
            [$this, 'render'],
            'dashicons-shield',
            90
        );
    }

    public function assets($hook){
        if ( $hook === 'toplevel_page_slf-dashboard' ) {
            wp_enqueue_style('slf-css', SLF_URL . 'assets/css/style.css', [], SLF_VERSION);
        }
    }

    public function render(){
        if ( ! current_user_can('manage_options') ) return;

        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'attempts';
        $ip_filter  = isset($_GET['ip']) ? sanitize_text_field($_GET['ip']) : '';

        echo '<div class="slf-wrap">';
        echo '<h1>🔒 Seguridad Login</h1>';
        echo '<div class="slf-tabs">';
        echo '<a class="slf-tab '.($active_tab==='attempts'?'active':'').'" href="'.esc_url(admin_url('admin.php?page=slf-dashboard&tab=attempts')).'">Intentos</a>';
        echo '<a class="slf-tab '.($active_tab==='blocked'?'active':'').'" href="'.esc_url(admin_url('admin.php?page=slf-dashboard&tab=blocked')).'">IPs Bloqueadas</a>';
        echo '</div>';

        echo '<form method="get" class="slf-filter">';
        echo '<input type="hidden" name="page" value="slf-dashboard"/>';
        echo '<input type="hidden" name="tab" value="'.esc_attr($active_tab).'"/>';
        echo '<input type="text" name="ip" placeholder="Filtrar por IP" value="'.esc_attr($ip_filter).'"/>';
        echo '<button class="button button-primary">Buscar</button>';
        echo '</form>';

        if ( $active_tab === 'blocked' ) {
            $this->render_blocked($ip_filter);
        } else {
            $this->render_attempts($ip_filter);
        }

        echo '</div>';
    }

    private function render_attempts($ip_filter){
        global $wpdb;
        $t_attempts = $wpdb->prefix . 'login_attempts';

        $where = '1=1';
        $params = [];
        if ( $ip_filter ) {
            $where .= ' AND ip LIKE %s';
            $params[] = '%' . $wpdb->esc_like($ip_filter) . '%';
        }
        $sql = "SELECT * FROM $t_attempts WHERE $where ORDER BY fecha DESC LIMIT 200";
        $rows = $params ? $wpdb->get_results( $wpdb->prepare($sql, $params) ) : $wpdb->get_results($sql);

        echo '<div class="slf-card"><h2>Intentos recientes (máx 200)</h2>';
        echo '<table class="slf-table"><thead><tr><th>ID</th><th>IP</th><th>Usuario</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>';
        if ( $rows ) {
            foreach ( $rows as $r ) {
                $badge = $r->estado === 'bloqueado' ? 'badge-danger' : ($r->estado === 'fallido' ? 'badge-warn' : 'badge-ok');
                echo '<tr><td>'.intval($r->id).'</td><td>'.esc_html($r->ip).'</td><td>'.esc_html($r->usuario).'</td><td>'.esc_html($r->fecha).'</td><td><span class="slf-badge '.$badge.'">'.esc_html($r->estado).'</span></td></tr>';
            }
        } else {
            echo '<tr><td colspan="5">Sin datos</td></tr>';
        }
        echo '</tbody></table></div>';
    }

    private function render_blocked($ip_filter){
        global $wpdb;
        $t_blocked = $wpdb->prefix . 'blocked_ips';

        $where = '1=1';
        $params = [];
        if ( $ip_filter ) {
            $where .= ' AND ip LIKE %s';
            $params[] = '%' . $wpdb->esc_like($ip_filter) . '%';
        }
        $sql = "SELECT * FROM $t_blocked WHERE $where ORDER BY expires_at DESC LIMIT 200";
        $rows = $params ? $wpdb->get_results( $wpdb->prepare($sql, $params) ) : $wpdb->get_results($sql);

        echo '<div class="slf-card"><h2>IPs Bloqueadas</h2>';
        echo '<table class="slf-table"><thead><tr><th>IP</th><th>Creado</th><th>Expira</th><th>Motivo</th><th>Acción</th></tr></thead><tbody>';
        if ( $rows ) {
            foreach ( $rows as $r ) {
                $expired = ( strtotime($r->expires_at) < current_time('timestamp') );
                echo '<tr>';
                echo '<td>'.esc_html($r->ip).'</td>';
                echo '<td>'.esc_html($r->created_at).'</td>';
                echo '<td>'.esc_html($r->expires_at). ($expired ? ' <span class="slf-badge badge-warn">expirado</span>' : '') .'</td>';
                echo '<td>'.esc_html($r->motivo).'</td>';
                echo '<td>';
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
                echo '<input type="hidden" name="action" value="slf_unlock_ip"/>';
                echo '<input type="hidden" name="ip" value="'.esc_attr($r->ip).'"/>';
                wp_nonce_field('slf_unlock_' . $r->ip, '_slf_nonce');
                echo '<button class="button">Desbloquear</button>';
                echo '</form>';
                echo '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="5">Sin IPs bloqueadas</td></tr>';
        }
        echo '</tbody></table></div>';
    }

    public function unlock_ip(){
        if ( ! current_user_can('manage_options') ) { wp_die('No permitido'); }
        $ip = isset($_POST['ip']) ? sanitize_text_field($_POST['ip']) : '';
        if ( ! $ip ) { wp_redirect( admin_url('admin.php?page=slf-dashboard&tab=blocked') ); exit; }
        check_admin_referer('slf_unlock_' . $ip, '_slf_nonce');

        global $wpdb;
        $t_blocked = $wpdb->prefix . 'blocked_ips';
        $wpdb->delete($t_blocked, ['ip' => $ip]);
        // limpiar transient
        $key = 'slf_login_' . md5($ip);
        delete_transient($key);
        delete_transient($key . '_lock');

        wp_redirect( admin_url('admin.php?page=slf-dashboard&tab=blocked&unlocked=1') );
        exit;
    }
}

new SLF_Admin();

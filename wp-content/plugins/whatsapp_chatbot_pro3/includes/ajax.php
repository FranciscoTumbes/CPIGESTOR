<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_action('wp_ajax_nopriv_wcp_save_answer','wcp_save_answer');
add_action('wp_ajax_wcp_save_answer','wcp_save_answer');
add_action('wp_ajax_wcp_get_session_summary','wcp_get_session_summary');
add_action('wp_ajax_nopriv_wcp_get_session_summary','wcp_get_session_summary');

function wcp_save_answer(){
    check_ajax_referer('wcp_nonce', 'nonce');
    global $wpdb;
    $session = sanitize_text_field($_POST['session_id'] ?? '');
    $question_id = intval($_POST['question_id'] ?? 0);
    $answer = sanitize_textarea_field($_POST['answer'] ?? '');
    if (!$session) $session = wp_generate_password(12, false);
    if ($question_id <= 0) wp_send_json_error(array('message'=>'question_id invalid'));
    $wpdb->insert(wcp_table('responses'), array('session_id'=>$session,'question_id'=>$question_id,'answer'=>$answer));
    wp_send_json_success(array('session_id'=>$session));
}

function wcp_get_session_summary(){
    check_ajax_referer('wcp_nonce', 'nonce');
    global $wpdb;
    $session = sanitize_text_field($_GET['session_id'] ?? '');
    if (!$session) wp_send_json_error(array('message'=>'session required'));
    $rows = $wpdb->get_results($wpdb->prepare("SELECT q.label, r.answer FROM " . wcp_table('responses') . " r LEFT JOIN " . wcp_table('questions') . " q ON q.id=r.question_id WHERE r.session_id=%s ORDER BY r.created_at ASC", $session), ARRAY_A);
    // build message
    $parts = array();
    foreach($rows as $r){ $parts[] = $r['label'] . ': ' . $r['answer']; }
    $message = implode("\n", $parts);
    wp_send_json_success(array('message'=>$message));
}

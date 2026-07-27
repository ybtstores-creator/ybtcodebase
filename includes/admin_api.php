<?php
/**
 * YBT Admin API (Legacy Wrapper)
 *
 * This file provides backward compatibility for the legacy `ybt_admin_api` action
 * and redirects it to the new object-oriented handlers.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Shared environment + direct-access guard
require_once __DIR__ . '/api-bootstrap.php';

// Register the legacy action and route it to the new handler
add_action('wp_ajax_ybt_admin_api', 'ybt_legacy_admin_api_bridge');

function ybt_legacy_admin_api_bridge() {
    // Security: Require admin capabilities for all admin API calls
    if (!current_user_can('manage_options')) {
        wp_send_json(array('success' => false, 'message' => 'Unauthorized: Admin access required'));
    }

    // CSRF protection: verify nonce
    check_ajax_referer('ybt_admin_nonce', 'nonce');
    
    _doing_it_wrong('AJAX: ybt_admin_api', 'The ybt_admin_api action is deprecated. Use the new object-oriented mobile API endpoints instead.', '3.3');

    $cmd = isset($_POST['cmd']) ? sanitize_text_field($_POST['cmd']) : '';

    if (!class_exists('YBT_API_Admin_Handler')) {
        wp_send_json(array('success' => false, 'message' => 'API System not loaded'));
    }

    $admin_handler = new YBT_API_Admin_Handler();
    $packing_handler = new YBT_API_Packing_Handler();

    switch ($cmd) {
        case 'dashboard_stats':
            $admin_handler->get_dashboard_stats();
            break;

        case 'scan':
            $admin_handler->scan_barcode();
            break;

        case 'update_status':
            $admin_handler->update_status();
            break;

        case 'get_users':
            $admin_handler->get_users();
            break;

        case 'get_orders':
            $admin_handler->get_orders();
            break;

        default:
            wp_send_json(array('success' => false, 'message' => 'Invalid command: ' . $cmd));
            break;
    }
}

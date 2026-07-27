<?php
/**
 * YBT API Router
 *
 * Routes AJAX requests to the appropriate handlers.
 */

if (!defined('ABSPATH')) exit;

class YBT_API_Router {

    private $auth_handler;
    private $tracking_handler;
    private $packing_handler;
    private $chat_handler;
    private $admin_handler;

    public function __construct() {
        $this->auth_handler = new YBT_API_Auth_Handler();
        $this->tracking_handler = new YBT_API_Tracking_Handler();
        $this->packing_handler = new YBT_API_Packing_Handler();
        $this->chat_handler = new YBT_API_Chat_Handler();
        $this->admin_handler = new YBT_API_Admin_Handler();
    }

    /**
     * Register all API endpoints
     */
    public function register_endpoints() {
        $endpoints = array(
            // Auth Endpoints
            // SECURITY FIX (W-M4): 'ybt_mobile_login' / 'ybt_mobile_register' are intentionally
            // NOT registered here. They are owned by includes/mobile-auth.php, whose handlers
            // enforce CSRF-token verification and rate limiting. Registering them here as well
            // created a load-order-dependent hazard: if this router ever ran first, the WP_Ajax
            // hook would bind to the handler that lacks those protections. One owner only.
            'ybt_mobile_update_fcm'      => array($this->auth_handler, 'update_fcm'),
            'ybt_mobile_register_token'  => array($this->auth_handler, 'update_fcm'),
            'ybt_mobile_unregister_token'=> array($this->auth_handler, 'unregister_fcm'),

            // User Data Endpoints
            'ybt_mobile_dashboard'       => array($this->tracking_handler, 'get_dashboard_stats'),
            'ybt_mobile_tracking'        => array($this->tracking_handler, 'get_tracking_items'),
            'ybt_mobile_add_tracking'    => array($this->tracking_handler, 'add_tracking'),
            'ybt_mobile_claim_parcel'    => array($this->tracking_handler, 'claim_parcel'),
            'ybt_mobile_search_tracking' => array($this->tracking_handler, 'search_tracking'),
            'ybt_mobile_dashboard_info'  => array($this->tracking_handler, 'get_dashboard_info'),

            // Packing Endpoints
            'ybt_mobile_request_packing' => array($this->packing_handler, 'request_packing'),
            'ybt_mobile_upload_payment'  => array($this->packing_handler, 'upload_payment'),
            'ybt_mobile_my_batches'      => array($this->packing_handler, 'get_my_batches'),

            // Chat Endpoints
            'ybt_mobile_chat'            => array($this->chat_handler, 'get_messages'),
            'ybt_mobile_send_chat'       => array($this->chat_handler, 'send_message'),

            // Admin Endpoints
            'ybt_mobile_admin_dashboard' => array($this->admin_handler, 'get_dashboard_stats'),
            'ybt_mobile_admin_users'     => array($this->admin_handler, 'get_users'),
            'ybt_mobile_admin_user_details' => array($this->admin_handler, 'get_user_details'),
            'ybt_mobile_admin_reset_password' => array($this->admin_handler, 'reset_password'),
            'ybt_mobile_admin_orders'     => array($this->admin_handler, 'get_orders'),
            'ybt_mobile_admin_add_tracking_bulk' => array($this->admin_handler, 'add_tracking_bulk'),
            'ybt_mobile_assign_parcel'    => array($this->admin_handler, 'assign_parcel'),
            'ybt_mobile_admin_update_status' => array($this->admin_handler, 'update_status'),
            'ybt_mobile_scan_barcode'    => array($this->admin_handler, 'scan_barcode'),
            'ybt_mobile_admin_upload_image' => array($this->admin_handler, 'upload_image'),
            'ybt_mobile_admin_update_item' => array($this->admin_handler, 'update_item'),
            'ybt_mobile_admin_delete_tracking' => array($this->admin_handler, 'delete_tracking'),

            'ybt_mobile_admin_get_chats'    => array($this->chat_handler, 'admin_get_chats'),
            'ybt_mobile_admin_get_messages' => array($this->chat_handler, 'admin_get_messages'),
            'ybt_mobile_admin_send_chat'    => array($this->chat_handler, 'admin_send_message'),

            'ybt_mobile_admin_packing_requests' => array($this->packing_handler, 'admin_get_packing_requests'),
            'ybt_mobile_admin_batch_details'    => array($this->packing_handler, 'admin_get_batch_details'),
            'ybt_mobile_admin_save_cartons'     => array($this->packing_handler, 'admin_save_cartons'),

            // Test Connection
            'ybt_test_connection'        => array($this, 'test_connection'),
        );

        foreach ($endpoints as $action => $callback) {
            $priv_hook = 'wp_ajax_' . $action;
            $nopriv_hook = 'wp_ajax_nopriv_' . $action;

            if (!has_action($priv_hook)) {
                add_action($priv_hook, $callback);
            }

            if (!has_action($nopriv_hook)) {
                add_action($nopriv_hook, $callback);
            }
        }
    }

    /**
     * Test Connection Endpoint
     *
     * SECURITY FIX (L5): Previously disclosed PHP version, WordPress version,
     * and plugin version to unauthenticated callers — information disclosure
     * that aids attackers in fingerprinting the stack. Now returns only a
     * minimal connectivity confirmation and the server time (already public
     * via HTTP headers). Version details are gated behind authentication.
     */
    public function test_connection() {
        // Minimal unauthenticated response — no software version disclosure.
        YBT_API_Response::success(array(
            'server_time'      => date('Y-m-d H:i:s'),
            'mobile_api_loaded' => true,
        ), 'Mobile API is working correctly!');
    }
}

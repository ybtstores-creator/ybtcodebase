<?php
/**
 * YBT Admin REST API - Isolated Admin-Only Endpoints
 *
 * This file creates a completely separate REST API namespace (ybt-admin/v1)
 * that does NOT interfere with existing ybt/v1 endpoints or any AJAX handlers.
 *
 * Supports BOTH JWT Bearer token AND API key authentication.
 * Zero changes to existing code - old endpoints remain fully operational.
 */

if (!defined('ABSPATH')) {
    exit;
}

class YBT_Admin_REST_API {

    private $namespace = 'ybt-admin/v1';
    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_filter('rest_pre_serve_request', array($this, 'add_cors_headers'), 10, 3);
    }

    public function add_cors_headers($served, $result, $request) {
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
        $allowed_origins = array(get_option('siteurl'), home_url());
        $custom_origins = get_option('ybt_allowed_cors_origins', '');
        if (!empty($custom_origins)) {
            $allowed_origins = array_merge($allowed_origins, array_filter(array_map('trim', explode(',', $custom_origins))));
        }
        if (!empty($origin) && in_array($origin, $allowed_origins, true)) {
            header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
            // SECURITY FIX (AUDIT-M4): Only send Allow-Credentials when there IS an origin.
            // For same-origin requests (no Origin header), credentials are implied — no CORS
            // headers needed. Sending Allow-Credentials unconditionally meant any whitelisted
            // origin (or future origin accidentally added to the whitelist) could make
            // credentialed requests cross-origin.
            header('Access-Control-Allow-Credentials: true');
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, X-API-Key, X-YBT-Signature, X-YBT-Timestamp, X-YBT-Current-Version');
        if ($request->get_method() === 'OPTIONS') {
            status_header(200);
            exit;
        }
        return $served;
    }

    public function register_routes() {
        // Auth endpoints
        register_rest_route($this->namespace, '/auth/login', array(
            'methods' => 'POST',
            'callback' => array($this, 'user_login'),
            'permission_callback' => '__return_true'
        ));

        register_rest_route($this->namespace, '/auth/verify', array(
            'methods' => 'POST',
            'callback' => array($this, 'verify_api_key'),
            'permission_callback' => array($this, 'require_api_key_or_admin_auth')
        ));

        register_rest_route($this->namespace, '/auth/capabilities', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_capabilities'),
            'permission_callback' => array($this, 'require_user_auth')
        ));

        // Dashboard
        register_rest_route($this->namespace, '/dashboard/stats', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_dashboard_stats'),
            'permission_callback' => array($this, 'require_user_auth')
        ));

        // Users
        register_rest_route($this->namespace, '/users', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_users'),
                'permission_callback' => array($this, 'require_admin_auth'),
                'args' => array(
                    'search' => array('sanitize_callback' => 'sanitize_text_field'),
                    'offset' => array('default' => 0, 'sanitize_callback' => 'absint'),
                    'limit' => array('default' => 50, 'sanitize_callback' => 'absint')
                )
            )
        ));

        register_rest_route($this->namespace, '/users/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_details'),
            'permission_callback' => array($this, 'require_admin_auth'),
            'args' => array('id' => array('required' => true, 'sanitize_callback' => 'absint'))
        ));

        register_rest_route($this->namespace, '/users/(?P<id>\d+)/reset-password', array(
            'methods' => 'POST',
            'callback' => array($this, 'reset_user_password'),
            'permission_callback' => array($this, 'require_admin_auth'),
            'args' => array(
                'id' => array('required' => true, 'sanitize_callback' => 'absint'),
                'new_password' => array('required' => true, 'sanitize_callback' => 'sanitize_text_field')
            )
        ));

        // Tracking
        register_rest_route($this->namespace, '/tracking', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_tracking'),
                'permission_callback' => array($this, 'require_user_auth'),
                'args' => array(
                    'status' => array('sanitize_callback' => 'sanitize_text_field'),
                    'search' => array('sanitize_callback' => 'sanitize_text_field'),
                    'user_id' => array('sanitize_callback' => 'absint'),
                    'has_images' => array('sanitize_callback' => 'sanitize_text_field'),
                    'offset' => array('default' => 0, 'sanitize_callback' => 'absint'),
                    'limit' => array('default' => 20, 'sanitize_callback' => 'absint')
                )
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'add_tracking_bulk'),
                'permission_callback' => array($this, 'require_admin_auth')
            )
        ));

        register_rest_route($this->namespace, '/tracking/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_tracking_by_id'),
                'permission_callback' => array($this, 'require_user_auth'),
                'args' => array('id' => array('required' => true, 'sanitize_callback' => 'absint'))
            ),
            array(
                'methods' => 'PUT',
                'callback' => array($this, 'update_tracking'),
                'permission_callback' => array($this, 'require_admin_auth'),
                'args' => array('id' => array('required' => true, 'sanitize_callback' => 'absint'))
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'delete_tracking'),
                'permission_callback' => array($this, 'require_admin_auth'),
                'args' => array('id' => array('required' => true, 'sanitize_callback' => 'absint'))
            )
        ));

        register_rest_route($this->namespace, '/tracking/(?P<id>\d+)/assign', array(
            'methods' => 'POST',
            'callback' => array($this, 'assign_parcel'),
            'permission_callback' => array($this, 'require_admin_auth'),
            'args' => array(
                'id' => array('required' => true, 'sanitize_callback' => 'absint'),
                'user_id' => array('required' => true, 'sanitize_callback' => 'absint')
            )
        ));

        register_rest_route($this->namespace, '/tracking/(?P<id>\d+)/image', array(
            'methods' => 'POST',
            'callback' => array($this, 'upload_tracking_image'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        register_rest_route($this->namespace, '/tracking/(?P<id>\d+)/image', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_tracking_image'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        register_rest_route($this->namespace, '/tracking/(?P<id>\d+)/images', array(
            'methods' => 'POST',
            'callback' => array($this, 'upload_tracking_images_bulk'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Bulk cleanup of old tracking images (free up disk space)
        // POST /ybt-admin/v1/tracking/cleanup-images
        //   body: { user_id?: int, older_than_days?: int, execute?: bool }
        //   - user_id omitted => all users
        //   - older_than_days default 90
        //   - execute=false (default) => DRY RUN, only report what would be deleted
        register_rest_route($this->namespace, '/tracking/cleanup-images', array(
            'methods' => 'POST',
            'callback' => array($this, 'cleanup_tracking_images'),
            'permission_callback' => array($this, 'require_admin_or_cookie_auth'),
            'args' => array(
                'user_id' => array('required' => false, 'sanitize_callback' => 'absint'),
                'older_than_days' => array('required' => false, 'sanitize_callback' => 'absint'),
                'execute' => array('required' => false, 'sanitize_callback' => 'rest_sanitize_boolean')
            )
        ));

        // Scan
        register_rest_route($this->namespace, '/scan', array(
            'methods' => 'POST',
            'callback' => array($this, 'scan_barcode'),
            'permission_callback' => array($this, 'require_user_auth')
        ));

        // Packing
        register_rest_route($this->namespace, '/packing-requests', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_packing_requests'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        register_rest_route($this->namespace, '/packing-requests/(?P<id>[a-zA-Z0-9_\-]+)/cartons', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_batch_cartons'),
                'permission_callback' => array($this, 'require_admin_auth')
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'save_batch_cartons'),
                'permission_callback' => array($this, 'require_admin_auth')
            )
        ));

        // Chat
        register_rest_route($this->namespace, '/chat/users', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_chat_users'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        register_rest_route($this->namespace, '/chat/(?P<user_id>\d+)/messages', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_chat_messages'),
                'permission_callback' => array($this, 'require_admin_auth')
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'send_chat_message'),
                'permission_callback' => array($this, 'require_admin_auth')
            )
        ));

        // Warehouse
        register_rest_route($this->namespace, '/warehouse', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_warehouse_settings'),
                'permission_callback' => array($this, 'require_admin_auth')
            ),
            array(
                'methods' => 'PUT',
                'callback' => array($this, 'update_warehouse_address'),
                'permission_callback' => array($this, 'require_admin_auth')
            )
        ));

        // Export
        register_rest_route($this->namespace, '/export', array(
            'methods' => 'POST',
            'callback' => array($this, 'export_data'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Settings - Alert/Popup
        register_rest_route($this->namespace, '/settings/alert', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_alert_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/alert', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_alert_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Settings - Email
        register_rest_route($this->namespace, '/settings/email', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_email_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/email', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_email_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Settings - SMS
        register_rest_route($this->namespace, '/settings/sms', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_sms_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/sms', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_sms_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Settings - Security (API key, IP whitelist)
        register_rest_route($this->namespace, '/settings/security', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_security_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/security', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_security_settings'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/security/rotate-key', array(
            'methods' => 'POST',
            'callback' => array($this, 'rotate_api_key'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Settings - Role Permissions
        register_rest_route($this->namespace, '/settings/roles', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_role_permissions'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/settings/roles', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_role_permissions'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));

        // Messages/Announcements
        register_rest_route($this->namespace, '/messages', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_messages'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/messages', array(
            'methods' => 'POST',
            'callback' => array($this, 'add_message'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
        register_rest_route($this->namespace, '/messages/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_message'),
            'permission_callback' => array($this, 'require_admin_auth')
        ));
    }

    // =========================================================================
    // AUTHENTICATION
    // =========================================================================

    /**
     * Get the authenticated user ID from the current request (JWT, API key, or WP session).
     * Returns 0 if no user context can be determined.
     */
    private function get_authenticated_user_id() {
        // 1. Try JWT via shared token extractor (Authorization header or POST body)
        $token = ybt_get_request_token();
        if (!empty($token)) {
            $token_data = ybt_validate_mobile_token($token);
            if ($token_data && !empty($token_data['user_id'])) {
                return (int) $token_data['user_id'];
            }
        }

        // 2. Check API key binding
        $api_key = isset($_SERVER['HTTP_X_API_KEY']) ? sanitize_text_field($_SERVER['HTTP_X_API_KEY']) : '';
        if (!empty($api_key)) {
            $key_user_id = (int) get_option('ybt_api_key_user_id', 0);
            if ($key_user_id > 0) {
                return $key_user_id;
            }
        }

        // 3. Fallback to WordPress session
        if (is_user_logged_in()) {
            return get_current_user_id();
        }

        return 0;
    }

    /**
     * Require any authenticated user (JWT token, API key, or WP session).
     * Used for endpoints that regular users need to access.
     */
    public function require_user_auth($request) {
        $user_id = $this->get_authenticated_user_id();

        if ($user_id > 0) {
            return true;
        }

        return new WP_Error('rest_forbidden', 'Authentication required', array('status' => 401));
    }

    /**
     * Require admin-level authentication (manage_options capability).
     * Used for sensitive admin-only endpoints.
     */
    public function require_admin_auth($request) {
        // Try JWT first
        $user_id = $this->get_authenticated_user_id();
        if ($user_id > 0) {
            $user = get_userdata($user_id);
            if ($user && user_can($user->ID, 'manage_options')) {
                return true;
            }
            return new WP_Error('rest_forbidden', 'Admin access required', array('status' => 403));
        }

        // Try API key from header (bcrypt verify)
        $api_key = $request->get_header('X-API-Key');
        if ($api_key) {
            $stored_key_hash = get_option('ybt_api_key_hash');
            if (!empty($stored_key_hash) && function_exists('ybt_verify_stored_api_key') && ybt_verify_stored_api_key($api_key, $stored_key_hash)) {
                $key_user_id = (int) get_option('ybt_api_key_user_id', 0);
                if ($key_user_id <= 0) {
                    return new WP_Error('rest_forbidden', 'API key not bound to any user. Configure ybt_api_key_user_id.', array('status' => 403));
                }
                $key_user = get_userdata($key_user_id);
                if (!$key_user || !user_can($key_user->ID, 'manage_options')) {
                    return new WP_Error('rest_forbidden', 'API key user lacks admin privileges', array('status' => 403));
                }
                return true;
            }
        }

        return new WP_Error('rest_forbidden', 'Authentication required', array('status' => 401));
    }

    /**
     * Permission check for admin UI pages (browser, cookie/session auth).
     *
     * WordPress REST automatically authenticates the logged-in admin via the
     * X-WP-Nonce header. If that succeeds, current_user_can('manage_options')
     * will be true. Falls back to the standard API-key / JWT admin auth so the
     * endpoint also works for external callers.
     */
    public function require_admin_or_cookie_auth($request) {
        // Cookie/session auth: only valid if a WP user is actually logged in
        // with admin capability AND the request passed nonce verification.
        if (function_exists('is_user_logged_in') && is_user_logged_in()) {
            if (current_user_can('manage_options')) {
                return true;
            }
            return new WP_Error('rest_forbidden', 'Admin capability required', array('status' => 403));
        }

        // Fall back to API key / JWT admin auth.
        return $this->require_admin_auth($request);
    }

    /**
     * Require either a valid API key OR admin authentication.
     * Used by /auth/verify — allows key verification but enforces key-based rate limiting.
     */
    public function require_api_key_or_admin_auth($request) {
        // First, try admin auth (JWT token or admin API key)
        $admin_result = $this->require_admin_auth($request);
        if ($admin_result === true) {
            return true;
        }

        // Fall back to API key from request body (for /auth/verify)
        $params = $request->get_json_params();
        $api_key = $params['api_key'] ?? '';
        if (empty($api_key)) {
            return new WP_Error('rest_forbidden', 'API key required', array('status' => 401));
        }

        $stored_key_hash = get_option('ybt_api_key_hash');
        if (empty($stored_key_hash)) {
            return new WP_Error('rest_forbidden', 'API key not configured on server', array('status' => 500));
        }

        if (!function_exists('ybt_verify_stored_api_key') || !ybt_verify_stored_api_key($api_key, $stored_key_hash)) {
            return new WP_Error('rest_forbidden', 'Invalid API key', array('status' => 401));
        }

        // Key is valid — permission granted
        return true;
    }

    /**
     * User login endpoint.
     *
     * Authenticates a WordPress user (admin or regular) with username/email and password.
     * Returns a JWT token on success. Supports both admin and regular user accounts.
     * The response includes the user's role and admin status for the client to adjust UI accordingly.
     *
     * Rate-limited to 5 attempts per 15 minutes per IP.
     */
    public function user_login($request) {
        // Rate limiting for login attempts (5 attempts per 15 minutes)
        $ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '0.0.0.0';
        if (function_exists('ybt_check_rate_limit') && !ybt_check_rate_limit('admin_rest_login', 5, 900)) {
            return new WP_Error('rate_limit', 'Too many failed attempts. Please try again later.', array('status' => 429));
        }

        $params = $request->get_json_params();
        $username = sanitize_user($params['username'] ?? '');
        $password = $params['password'] ?? '';

        if (empty($username) || empty($password)) {
            return new WP_Error('missing_credentials', 'Username and password required', array('status' => 400));
        }

        $user = wp_authenticate($username, $password);
        if (is_wp_error($user)) {
            if (function_exists('ybt_log_security_event')) {
                ybt_log_security_event('REST_LOGIN_FAILED', array('ip' => $ip, 'username' => $username));
            }
            return new WP_Error('invalid_credentials', 'Invalid username or password', array('status' => 401));
        }

        // Clear rate limit on successful login
        if (function_exists('ybt_clear_rate_limit')) {
            ybt_clear_rate_limit('admin_rest_login');
        }

        // Determine role and admin status from the actual user
        $is_admin = user_can($user->ID, 'manage_options');
        $role_str = $is_admin ? 'admin' : 'user';

        $token = ybt_generate_mobile_token($user->ID);

        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'user_id' => $user->ID,
                'username' => $user->user_login,
                'email' => $user->user_email,
                'display_name' => $user->display_name,
                'custom_user_id' => get_user_meta($user->ID, 'ybt_custom_user_id', true) ?: 'Pending',
                'role' => $role_str,
                'is_admin' => $is_admin,
                'token' => $token
            )
        ));
    }

    public function verify_api_key($request) {
        // SECURITY FIX: Enforce HTTPS to prevent API key interception (is_ssl is the WP API)
        $is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', array('127.0.0.1', '::1'), true);
        if (!is_ssl() && !$is_local) {
            return new WP_Error('invalid_request', 'HTTPS connection required for API key verification', array('status' => 403));
        }

        // IP-based rate limiting: 10 attempts per 15 minutes
        $ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '0.0.0.0';
        if (function_exists('ybt_check_rate_limit') && !ybt_check_rate_limit('verify_api_key', 10, 900)) {
            return new WP_Error('rate_limit', 'Too many attempts. Please try again later.', array('status' => 429));
        }

        $params = $request->get_json_params();
        $api_key = $params['api_key'] ?? '';

        if (empty($api_key)) {
            return new WP_Error('missing_key', 'API key required', array('status' => 400));
        }

        // Key-based rate limiting: track attempts per submitted key hash (separate from IP limit)
        // Prevents key enumeration even when rotating source IPs
        $key_hash_short = substr(hash('sha256', $api_key), 0, 20);
        $key_rate_key = 'ybt_verify_key_rate_' . $key_hash_short;
        $key_attempts = get_transient($key_rate_key);
        if ($key_attempts === false) {
            $key_attempts = 0;
        }
        if ($key_attempts >= 5) {
            return new WP_Error('rate_limit', 'Too many verification attempts for this key. Please try again later.', array('status' => 429));
        }
        set_transient($key_rate_key, $key_attempts + 1, 900);

        $stored_key_hash = get_option('ybt_api_key_hash');
        if (empty($stored_key_hash)) {
            return new WP_Error('not_configured', 'API key not configured on server', array('status' => 500));
        }

        if (function_exists('ybt_verify_stored_api_key') && ybt_verify_stored_api_key($api_key, $stored_key_hash)) {
            return rest_ensure_response(array('success' => true, 'data' => array('verified' => true)));
        }

        return new WP_Error('invalid_key', 'Invalid API key', array('status' => 401));
    }

    public function get_capabilities($request) {
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'server_version' => defined('YBT_VERSION') ? YBT_VERSION : 'unknown',
                'capabilities' => array('bulk_tracking', 'image_upload', 'carton_management', 'export_csv', 'chat', 'warehouse'),
                'deprecated_endpoints' => array('ybt_admin_api'),
                'feature_flags' => array(
                    'feature_tracking_bulk_upload' => true,
                    'feature_analytics_v2' => false,
                    'feature_export_csv' => true,
                    'feature_chat_v2' => true,
                    'feature_warehouse_v2' => true,
                    'feature_security_audit' => false,
                    'feature_notifications_v2' => false
                )
            )
        ));
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================

    public function get_dashboard_stats($request) {
        global $wpdb;

        $tracking_table = $wpdb->prefix . 'ybt_tracking';

        // Guard: Check table exists before querying (prevents PHP fatal errors)
        if (function_exists('ybt_table_exists') && !ybt_table_exists($tracking_table)) {
            return new WP_Error('db_not_ready', 'Database table not initialized', array('status' => 503));
        }

        // Check if the caller is an admin or a regular user
        $user_id = $this->get_authenticated_user_id();
        $is_admin = $user_id > 0 && user_can($user_id, 'manage_options');

        if ($is_admin) {
            // Admin: return global stats (cached)
            $cache = function_exists('ybt_cache') ? ybt_cache() : null;
            if ($cache) {
                $stats = $cache->remember('admin_dashboard_stats', function() use ($wpdb, $tracking_table) {
                    return self::compute_dashboard_stats($wpdb, $tracking_table);
                }, 60, 'dashboard');
            } else {
                $stats = self::compute_dashboard_stats($wpdb, $tracking_table);
            }
        } else {
            // Regular user: return only their own item counts
            $stats = self::compute_user_stats($wpdb, $tracking_table, $user_id);
        }

        return rest_ensure_response(array('success' => true, 'data' => $stats));
    }

    /**
     * Compute dashboard stats for a specific user.
     */
    private static function compute_user_stats($wpdb, $tracking_table, $user_id) {
        $row = $wpdb->get_row($wpdb->prepare("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'not_received' THEN 1 ELSE 0 END) as not_received,
                SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as received,
                SUM(CASE WHEN status = 'packing_in_progress' THEN 1 ELSE 0 END) as packing_in_progress,
                SUM(CASE WHEN status = 'packed' THEN 1 ELSE 0 END) as packed,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN (images IS NULL OR images = '') AND status != 'not_received' THEN 1 ELSE 0 END) as without_images,
                SUM(CASE WHEN DATE(date_added) = CURDATE() THEN 1 ELSE 0 END) as today_added
            FROM {$tracking_table}
            WHERE user_id = %d
        ", $user_id), ARRAY_A);

        if (!$row) {
            return array(
                'total_users' => 1,
                'total_tracking' => 0,
                'not_received' => 0,
                'received' => 0,
                'packing_in_progress' => 0,
                'packed' => 0,
                'completed' => 0,
                'pending_packing' => 0,
                'without_images' => 0,
                'today_added' => 0
            );
        }

        return array(
            'total_users' => 1,
            'total_tracking' => (int) $row['total'],
            'not_received' => (int) $row['not_received'],
            'received' => (int) $row['received'],
            'packing_in_progress' => (int) $row['packing_in_progress'],
            'packed' => (int) $row['packed'],
            'completed' => (int) $row['completed'],
            'pending_packing' => (int) $row['packing_in_progress'],
            'without_images' => (int) $row['without_images'],
            'today_added' => (int) $row['today_added']
        );
    }

    /**
     * Compute dashboard stats from a single grouped query.
     * Extracted for caching support.
     */
    private static function compute_dashboard_stats($wpdb, $tracking_table) {
        $total_users = count_users();

        // Single grouped query replaces 3 separate COUNT queries
        // SECURITY FIX (L3): Use prepare() even for queries with no user input
        $row = $wpdb->get_row($wpdb->prepare("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'not_received' THEN 1 ELSE 0 END) as not_received,
                SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as received,
                SUM(CASE WHEN status = 'packing_in_progress' THEN 1 ELSE 0 END) as packing_in_progress,
                SUM(CASE WHEN status = 'packed' THEN 1 ELSE 0 END) as packed,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN (images IS NULL OR images = '') AND status != 'not_received' THEN 1 ELSE 0 END) as without_images,
                SUM(CASE WHEN DATE(date_added) = CURDATE() THEN 1 ELSE 0 END) as today_added
            FROM {$tracking_table}
        "), ARRAY_A);

        if (!$row) {
            return array(
                'total_users' => $total_users['total_users'],
                'total_tracking' => 0,
                'not_received' => 0,
                'received' => 0,
                'packing_in_progress' => 0,
                'packed' => 0,
                'completed' => 0,
                'pending_packing' => 0,
                'without_images' => 0,
                'today_added' => 0
            );
        }

        return array(
            'total_users' => $total_users['total_users'],
            'total_tracking' => (int) $row['total'],
            'not_received' => (int) $row['not_received'],
            'received' => (int) $row['received'],
            'packing_in_progress' => (int) $row['packing_in_progress'],
            'packed' => (int) $row['packed'],
            'completed' => (int) $row['completed'],
            'pending_packing' => (int) $row['packing_in_progress'],
            'without_images' => (int) $row['without_images'],
            'today_added' => (int) $row['today_added']
        );
    }

    // =========================================================================
    // USERS
    // =========================================================================

    public function get_users($request) {
        $search = $request->get_param('search') ?: '';
        $offset = $request->get_param('offset') ?: 0;
        $limit = min($request->get_param('limit') ?: 50, 100);

        $args = array('order' => 'DESC', 'orderby' => 'registered', 'number' => $limit, 'offset' => $offset);
        if (!empty($search)) {
            $args['search'] = "*{$search}*";
            $args['search_columns'] = array('user_login', 'user_email', 'display_name');
        }

        $user_query = new WP_User_Query($args);
        $users = array_map(function($user) {
            return array(
                'id' => $user->ID,
                'username' => $user->user_login,
                'email' => $user->user_email,
                'custom_id' => get_user_meta($user->ID, 'ybt_custom_user_id', true) ?: 'Pending',
                'registered' => $user->user_registered,
                'role' => reset($user->roles) ?: ''
            );
        }, $user_query->get_results());

        return rest_ensure_response(array(
            'success' => true,
            'data' => array('users' => $users, 'total' => $user_query->get_total())
        ));
    }

    public function get_user_details($request) {
        global $wpdb;
        $user_id = $request->get_param('id');
        $user = get_userdata($user_id);
        if (!$user) return new WP_Error('not_found', 'User not found', array('status' => 404));

        $parcels = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE user_id = %d ORDER BY date_added DESC LIMIT 10",
            $user_id
        ), ARRAY_A);

        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'profile' => array(
                    'id' => $user->ID, 'username' => $user->user_login,
                    'email' => $user->user_email,
                    'custom_id' => get_user_meta($user->ID, 'ybt_custom_user_id', true) ?: 'Pending',
                    'registered' => $user->user_registered
                ),
                'recent_parcels' => $parcels
            )
        ));
    }

    public function reset_user_password($request) {
        // SECURITY FIX: Verify the authenticated user has admin capability
        if (!current_user_can('manage_options')) {
            return new WP_Error('forbidden', 'Admin access required to reset passwords', array('status' => 403));
        }

        $user_id = absint($request->get_param('id'));
        $new_password = $request->get_param('new_password');

        if (!$user_id || empty($new_password)) {
            return new WP_Error('missing_data', 'User ID and password required', array('status' => 400));
        }

        // Use centralized password validation from YBT_Security
        // SECURITY FIX (AUDIT-L4): Use getInstance() instead of new.
        // YBT_Security is a singleton. Calling 'new' creates a second instance
        // that does not share state (blocked IPs, rate limit cache) with the singleton,
        // potentially allowing circumvention of security controls.
        $security = YBT_Security::getInstance();
        $validation = $security->validate_password($new_password);
        if (!$validation['valid']) {
            return new WP_Error('weak_password', implode(' ', $validation['errors']), array('status' => 400));
        }

        if (!get_userdata($user_id)) {
            return new WP_Error('not_found', 'User not found', array('status' => 404));
        }

        wp_set_password($new_password, $user_id);

        // SECURITY FIX: Notify user via email when admin resets their password
        if (function_exists('ybt_notify_password_reset')) {
            $admin_ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '';
            ybt_notify_password_reset($user_id, $admin_ip);
        }

        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Password reset successfully')));
    }

    // =========================================================================
    // TRACKING
    // =========================================================================

    /**
     * SECURITY FIX (IDOR): Get the authenticated admin user ID from API key binding or WP session.
     */
    private function get_admin_user_id() {
        // 1. Check API key binding
        $api_key = isset($_SERVER['HTTP_X_API_KEY']) ? sanitize_text_field($_SERVER['HTTP_X_API_KEY']) : '';
        if (!empty($api_key)) {
            $key_user_id = (int) get_option('ybt_api_key_user_id', 0);
            if ($key_user_id > 0) {
                return $key_user_id;
            }
        }

        // 2. Fallback to WordPress session
        if (is_user_logged_in()) {
            return get_current_user_id();
        }

        return 0;
    }

    /**
     * SECURITY FIX (IDOR): Verify tracking item exists and log access for audit trail.
     * For admin endpoints, this is defense-in-depth — admins can access all items,
     * but we log who accessed what for security monitoring.
     *
     * @param int $tracking_id The tracking item ID
     * @return array|WP_Error ['exists' => bool, 'item' => object|null, 'error' => WP_Error|null]
     */
    private function verify_tracking_exists($tracking_id) {
        global $wpdb;

        $tracking_id = intval($tracking_id);
        if ($tracking_id <= 0) {
            return array('exists' => false, 'item' => null, 'error' => new WP_Error('invalid_id', 'Invalid tracking ID', array('status' => 400)));
        }

        $item = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE id = %d",
            $tracking_id
        ));

        if (!$item) {
            return array('exists' => false, 'item' => null, 'error' => new WP_Error('not_found', 'Tracking item not found', array('status' => 404)));
        }

        // Log admin access for audit trail (defense-in-depth)
        $admin_user_id = $this->get_admin_user_id();
        if (function_exists('ybt_log_security_event')) {
            ybt_log_security_event('admin_tracking_access', array(
                'admin_user_id' => $admin_user_id,
                'tracking_id' => $tracking_id,
                'item_owner' => (int) $item->user_id
            ));
        }

        return array('exists' => true, 'item' => $item, 'error' => null);
    }

    public function get_tracking($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'ybt_tracking';
        $status = $request->get_param('status');
        $search = $request->get_param('search');
        $user_id_param = $request->get_param('user_id');
        $has_images = $request->get_param('has_images');
        $offset = $request->get_param('offset') ?: 0;
        $limit = min($request->get_param('limit') ?: 20, 100);

        // Determine caller identity and scope
        $auth_user_id = $this->get_authenticated_user_id();
        $is_admin = $auth_user_id > 0 && user_can($auth_user_id, 'manage_options');

        // Non-admin callers can only see their own items
        if (!$is_admin && $auth_user_id > 0) {
            $user_id_param = $auth_user_id;
        }

        $where = array('1=1');
        $params = array();

        if ($status && $status !== 'all') { $where[] = 'status = %s'; $params[] = $status; }
        if ($user_id_param) { $where[] = 'user_id = %d'; $params[] = $user_id_param; }
        if ($has_images === 'no') { $where[] = "(images IS NULL OR images = '')"; }
        elseif ($has_images === 'yes') { $where[] = "images IS NOT NULL AND images != ''"; }
        if ($search) { $where[] = '(tracking_number LIKE %s OR description LIKE %s OR username LIKE %s)'; $wild = '%' . $wpdb->esc_like($search) . '%'; $params[] = $wild; $params[] = $wild; $params[] = $wild; }

        $where_sql = implode(' AND ', $where);
        $items = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE $where_sql ORDER BY date_added DESC LIMIT %d OFFSET %d", array_merge($params, array($limit, $offset))), ARRAY_A);
        $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE $where_sql", $params));

        // Ensure integer types
        foreach ($items as &$item) { $item['id'] = (int) $item['id']; $item['user_id'] = (int) $item['user_id']; $item['item_count'] = (int) $item['item_count']; }

        return rest_ensure_response(array('success' => true, 'data' => array('items' => $items, 'total' => $total)));
    }

    public function get_tracking_by_id($request) {
        global $wpdb;
        $id = $request->get_param('id');
        $auth_user_id = $this->get_authenticated_user_id();
        $is_admin = $auth_user_id > 0 && user_can($auth_user_id, 'manage_options');

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($id);
        if (!$check['exists']) {
            return $check['error'];
        }

        // Non-admin users can only access their own items
        $item = $check['item'];
        if (!$is_admin && $auth_user_id > 0 && (int) $item->user_id !== $auth_user_id) {
            if (function_exists('ybt_log_security_event')) {
                ybt_log_security_event('idor_attempt', array(
                    'user_id' => $auth_user_id,
                    'tracking_id' => $id,
                    'item_owner' => (int) $item->user_id
                ));
            }
            return new WP_Error('rest_forbidden', 'You do not have permission to access this tracking item', array('status' => 403));
        }

        $item = (array) $item;
        $table = $wpdb->prefix . 'ybt_tracking';

        // Ensure integer types for Android compatibility
        $item['id'] = (int) $item['id'];
        $item['user_id'] = (int) $item['user_id'];
        $item['item_count'] = (int) $item['item_count'];

        // Fetch cartons for this tracking item if it has a batch
        $cartons = array();
        if (!empty($item['batch_id'])) {
            $cartons = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ybt_cartons WHERE batch_id = %s ORDER BY carton_number ASC",
                $item['batch_id']
            ), ARRAY_A);
        }

        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'item' => $item,
                'cartons' => $cartons
            )
        ));
    }

    public function add_tracking_bulk($request) {
        global $wpdb;
        $params = $request->get_json_params();
        $tracking_numbers = isset($params['tracking_numbers']) ? array_map('trim', explode(',', $params['tracking_numbers'])) : array();
        $target_user_id = isset($params['target_user_id']) ? (int) $params['target_user_id'] : 0;
        $description = sanitize_text_field($params['description'] ?? '');
        $item_count = (int) ($params['item_count'] ?? 1);
        $shipping_method = sanitize_text_field($params['shipping_method'] ?? 'sea');

        if (empty($tracking_numbers)) {
            return new WP_Error('missing_data', 'Tracking numbers required', array('status' => 400));
        }

        $table = $wpdb->prefix . 'ybt_tracking';
        $added = 0;
        $target_user = $target_user_id > 0 ? get_userdata($target_user_id) : null;
        $timestamp = current_time('mysql');

        foreach ($tracking_numbers as $number) {
            $number = strtoupper(trim($number));
            if (empty($number)) continue;

            $existing = $wpdb->get_row($wpdb->prepare("SELECT id FROM $table WHERE UPPER(tracking_number) = %s", $number));
            if ($existing) {
                $wpdb->update($table, array('status' => 'received', 'date_received' => $timestamp, 'user_id' => $target_user_id ?: $existing->user_id, 'username' => $target_user ? $target_user->user_login : $existing->username), array('id' => $existing->id));
            } else {
                $wpdb->insert($table, array('tracking_number' => $number, 'user_id' => $target_user_id ?: 0, 'username' => $target_user ? $target_user->user_login : 'Anonymous', 'description' => $description, 'item_count' => $item_count, 'status' => 'received', 'shipping_method' => $shipping_method, 'date_added' => $timestamp, 'date_received' => $timestamp));
            }
            $added++;
        }

        return rest_ensure_response(array('success' => true, 'data' => array('message' => "Successfully processed $added parcel(s)", 'added' => $added)));
    }

    public function update_tracking($request) {
        global $wpdb;
        $id = $request->get_param('id');
        $params = $request->get_json_params();
        $table = $wpdb->prefix . 'ybt_tracking';

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($id);
        if (!$check['exists']) {
            return $check['error'];
        }
        $item = $check['item'];

        $update_data = array();
        if (isset($params['status'])) {
            // Whitelist valid status values
            $valid_statuses = array('not_received', 'received', 'packing_in_progress', 'packed', 'completed');
            if (!in_array($params['status'], $valid_statuses, true)) {
                return new WP_Error('invalid_status', 'Invalid status value', array('status' => 400));
            }
            $update_data['status'] = $params['status'];
            if ($params['status'] === 'received' && empty($item->date_received)) $update_data['date_received'] = current_time('mysql');
            elseif ($params['status'] === 'packed' && empty($item->date_packed)) $update_data['date_packed'] = current_time('mysql');
            elseif ($params['status'] === 'completed' && empty($item->date_completed)) $update_data['date_completed'] = current_time('mysql');
        }
        if (isset($params['item_count'])) $update_data['item_count'] = (int) $params['item_count'];
        if (isset($params['description'])) $update_data['description'] = sanitize_textarea_field($params['description']);
        if (isset($params['admin_notes'])) $update_data['admin_notes'] = sanitize_textarea_field($params['admin_notes']);

        if (empty($update_data)) return new WP_Error('missing_data', 'No data to update', array('status' => 400));

        $wpdb->update($table, $update_data, array('id' => $id));
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Tracking updated')));
    }

    public function delete_tracking($request) {
        global $wpdb;
        $id = $request->get_param('id');
        $table = $wpdb->prefix . 'ybt_tracking';

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($id);
        if (!$check['exists']) {
            return $check['error'];
        }

        $wpdb->delete($table, array('id' => $id));
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Tracking deleted')));
    }

    public function assign_parcel($request) {
        global $wpdb;
        $tracking_id = $request->get_param('id');
        $user_id = $request->get_param('user_id');

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($tracking_id);
        if (!$check['exists']) {
            return $check['error'];
        }

        $target_user = get_userdata($user_id);
        if (!$target_user) return new WP_Error('not_found', 'User not found', array('status' => 404));

        $wpdb->update($wpdb->prefix . 'ybt_tracking', array('user_id' => $user_id, 'username' => $target_user->user_login), array('id' => $tracking_id));
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Parcel assigned')));
    }

    public function upload_tracking_image($request) {
        // Multipart file upload - handled via WordPress media functions
        // SECURITY FIX (X1.2): Route is /tracking/{id}/image so param is 'id', not 'tracking_id'.
        $tracking_id = $request->get_param('id');
        if (!$tracking_id) return new WP_Error('missing_data', 'Tracking ID required', array('status' => 400));

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($tracking_id);
        if (!$check['exists']) {
            return $check['error'];
        }

        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('missing_file', 'No image uploaded', array('status' => 400));
        }

        if (!function_exists('wp_handle_upload')) require_once(ABSPATH . 'wp-admin/includes/file.php');
        $upload = wp_handle_upload($_FILES['image'], array(
            'test_form' => false,
            'mimes' => array(
                'jpg|jpeg|jpe' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
            )
        ));
        if (isset($upload['error'])) return new WP_Error('upload_failed', $upload['error'], array('status' => 500));

        global $wpdb;
        $item = $wpdb->get_row($wpdb->prepare("SELECT images FROM {$wpdb->prefix}ybt_tracking WHERE id = %d", $tracking_id));
        $existing_images = $item && $item->images ? explode(',', $item->images) : array();
        $existing_images[] = $upload['url'];
        $wpdb->update($wpdb->prefix . 'ybt_tracking', array('images' => implode(',', array_unique($existing_images))), array('id' => $tracking_id));

        return rest_ensure_response(array('success' => true, 'data' => array('url' => $upload['url'])));
    }

    public function delete_tracking_image($request) {
        $tracking_id = $request->get_param('id');
        $params = $request->get_json_params();
        $image_url = sanitize_text_field($params['image_url'] ?? '');

        if (!$tracking_id || empty($image_url)) {
            return new WP_Error('missing_data', 'Tracking ID and image URL required', array('status' => 400));
        }

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($tracking_id);
        if (!$check['exists']) {
            return $check['error'];
        }

        global $wpdb;
        $item = $wpdb->get_row($wpdb->prepare("SELECT images FROM {$wpdb->prefix}ybt_tracking WHERE id = %d", $tracking_id));

        if (!$item || empty($item->images)) {
            return new WP_Error('not_found', 'No images found', array('status' => 404));
        }

        $images = explode(',', $item->images);
        $new_images = array_filter($images, function($url) use ($image_url) {
            return trim($url) !== trim($image_url);
        });

        $wpdb->update(
            $wpdb->prefix . 'ybt_tracking',
            array('images' => implode(',', $new_images)),
            array('id' => $tracking_id)
        );

        // Physically delete file if it's on our server
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'];
        $file_path = $base_dir . '/' . basename(wp_parse_url($image_url, PHP_URL_PATH));
        if (strpos(realpath($file_path), realpath($base_dir)) === 0 && file_exists($file_path)) {
            @unlink($file_path);
        }

        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Image deleted')));
    }

    /**
     * Bulk-clean old tracking images to free up disk space.
     *
     * POST /ybt-admin/v1/tracking/cleanup-images
     *   body:
     *     user_id          (optional) only this user's items; omit for all users
     *     older_than_days  (optional, default 90) only images whose tracking item
     *                      is older than N days
     *     execute          (optional, default false) DRY RUN unless true
     *
     * Deletes the actual image FILES on disk (under wp-content/uploads) and strips
     * the deleted URLs from the ybt_tracking.images column. It does NOT delete the
     * tracking rows themselves — only their attached images.
     *
     * Always DRY-RUN first: call without execute (or execute=false) to preview
     * counts + total bytes that would be reclaimed.
     */
    public function cleanup_tracking_images($request) {
        $params = $request->get_json_params() ?: $request->get_body_params();

        $user_id = isset($params['user_id']) ? absint($params['user_id']) : 0;
        $older_than_days = isset($params['older_than_days']) ? absint($params['older_than_days']) : 90;
        if ($older_than_days <= 0) {
            $older_than_days = 90;
        }
        $execute = !empty($params['execute']);

        global $wpdb;
        $table = $wpdb->prefix . 'ybt_tracking';

        // Build the WHERE clause for "old" tracking items.
        $where = "WHERE (images IS NOT NULL AND images != '')";
        $where_args = array();
        if ($user_id > 0) {
            $where .= " AND user_id = %d";
            $where_args[] = $user_id;
        }
        // Only items older than N days (date_added is a DATETIME).
        $where .= " AND date_added < DATE_SUB(NOW(), INTERVAL %d DAY)";
        $where_args[] = $older_than_days;

        $sql = "SELECT id, images, date_added FROM {$table} {$where}";
        if (!empty($where_args)) {
            $sql = $wpdb->prepare($sql, ...$where_args);
        }
        $rows = $wpdb->get_results($sql);

        if (empty($rows)) {
            return rest_ensure_response(array(
                'success' => true,
                'data'   => array(
                    'executed'        => $execute,
                    'items_scanned'   => 0,
                    'images_removed'  => 0,
                    'bytes_freed'     => 0,
                    'bytes_freed_human' => '0 B',
                    'message'         => 'No old tracking images found for the given criteria.',
                ),
            ));
        }

        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'];
        $base_real = realpath($base_dir);

        $images_removed = 0;
        $bytes_freed = 0;
        $items_updated = 0;
        $item_ids_updated = array();

        foreach ($rows as $row) {
            $urls = array_filter(array_map('trim', explode(',', $row->images)));
            if (empty($urls)) {
                continue;
            }

            $remaining = array();
            foreach ($urls as $url) {
                $file_path = $base_dir . '/' . basename(wp_parse_url($url, PHP_URL_PATH));
                $real_path = realpath($file_path);

                // Traversal guard: only delete files inside wp-content/uploads.
                if ($real_path === false || $base_real === false || strpos($real_path, $base_real) !== 0) {
                    $remaining[] = $url; // keep — outside uploads or missing
                    continue;
                }

                $ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
                $allowed_ext = array('jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp');
                if (!in_array($ext, $allowed_ext, true)) {
                    $remaining[] = $url; // keep — not an image
                    continue;
                }

                if ($execute) {
                    if (file_exists($real_path)) {
                        $bytes_freed += filesize($real_path);
                        @unlink($real_path);
                    }
                    $images_removed++;
                } else {
                    // Dry run: just count what *would* be deleted.
                    if (file_exists($real_path)) {
                        $bytes_freed += filesize($real_path);
                    }
                    $images_removed++;
                }

                // URL is dropped from the DB in both modes (kept in $remaining only if kept).
            }

            // Update the DB images column: keep only URLs we did NOT delete.
            if ($execute) {
                $new_images = implode(',', array_filter($remaining));
                $wpdb->update($table, array('images' => $new_images), array('id' => $row->id));
                $items_updated++;
                $item_ids_updated[] = (int) $row->id;
            }
        }

        return rest_ensure_response(array(
            'success' => true,
            'data'   => array(
                'executed'          => $execute,
                'items_scanned'     => count($rows),
                'items_updated'     => $items_updated,
                'images_removed'    => $images_removed,
                'bytes_freed'       => $bytes_freed,
                'bytes_freed_human' => size_format($bytes_freed),
                'message'           => $execute
                    ? "Removed {$images_removed} old image(s), freed " . size_format($bytes_freed) . "."
                                       : "DRY RUN: would remove {$images_removed} old image(s) and free " . size_format($bytes_freed) . ". Set execute=true to apply.",
            ),
        ));
    }

    public function upload_tracking_images_bulk($request) {
        $tracking_id = $request->get_param('id');
        if (!$tracking_id) return new WP_Error('missing_data', 'Tracking ID required', array('status' => 400));

        // SECURITY FIX (IDOR): Verify tracking item exists and log access
        $check = $this->verify_tracking_exists($tracking_id);
        if (!$check['exists']) {
            return $check['error'];
        }

        if (empty($_FILES['images']) || empty($_FILES['images']['name'][0])) {
            return new WP_Error('missing_file', 'No images uploaded', array('status' => 400));
        }

        if (!function_exists('wp_handle_upload')) require_once(ABSPATH . 'wp-admin/includes/file.php');

        $uploaded_urls = array();
        $files = $_FILES['images'];
        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            $file_array = array(
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            );

            if ($file_array['error'] !== UPLOAD_ERR_OK) continue;

            // Move tmp file to proper location
            $tmp = wp_tempnam($file_array['name']);
            move_uploaded_file($file_array['tmp_name'], $tmp);
            $file_array['tmp_name'] = $tmp;

            $_FILES['image'] = $file_array;
            $upload = wp_handle_upload($file_array, array(
                'test_form' => false,
                'mimes' => array(
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png' => 'image/png',
                    'gif' => 'image/gif',
                    'webp' => 'image/webp',
                )
            ));

            if (!isset($upload['error']) && isset($upload['url'])) {
                $uploaded_urls[] = $upload['url'];
            }

            @unlink($tmp);
        }

        if (!empty($uploaded_urls)) {
            global $wpdb;
            $item = $wpdb->get_row($wpdb->prepare("SELECT images FROM {$wpdb->prefix}ybt_tracking WHERE id = %d", $tracking_id));
            $existing = $item && $item->images ? explode(',', $item->images) : array();
            $all_images = array_merge($existing, $uploaded_urls);
            $wpdb->update(
                $wpdb->prefix . 'ybt_tracking',
                array('images' => implode(',', array_unique($all_images))),
                array('id' => $tracking_id)
            );
        }

        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'uploaded' => count($uploaded_urls),
                'urls' => $uploaded_urls
            )
        ));
    }

    public function scan_barcode($request) {
        global $wpdb;
        $params = $request->get_json_params();
        $barcode = strtoupper(trim($params['barcode'] ?? ''));
        if (empty($barcode)) return new WP_Error('missing_data', 'Barcode required', array('status' => 400));

        $auth_user_id = $this->get_authenticated_user_id();
        $is_admin = $auth_user_id > 0 && user_can($auth_user_id, 'manage_options');

        $table = $wpdb->prefix . 'ybt_tracking';
        $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE UPPER(tracking_number) = %s", $barcode), ARRAY_A);

        if (!$item) {
            // Only admins can create new items on scan
            if (!$is_admin) {
                return new WP_Error('not_found', 'No tracking item found with that barcode', array('status' => 404));
            }
            $wpdb->insert($table, array('tracking_number' => $barcode, 'user_id' => 0, 'username' => 'Anonymous', 'status' => 'received', 'date_added' => current_time('mysql'), 'date_received' => current_time('mysql'), 'shipping_method' => 'sea', 'item_count' => 1));
            return rest_ensure_response(array('success' => true, 'data' => array('tracking_number' => $barcode, 'status' => 'received', 'is_new' => true)));
        }

        // Non-admin users can only scan their own items
        if (!$is_admin && $auth_user_id > 0) {
            $owner_id = isset($item['user_id']) ? (int) $item['user_id'] : 0;
            if ($owner_id !== $auth_user_id) {
                return new WP_Error('not_found', 'No tracking item found with that barcode', array('status' => 404));
            }
        }

        if ($item['status'] === 'not_received') {
            $wpdb->update($table, array('status' => 'received', 'date_received' => current_time('mysql')), array('id' => $item['id']));
            $item['status'] = 'received';
        }

        return rest_ensure_response(array('success' => true, 'data' => $item));
    }

    // =========================================================================
    // PACKING
    // =========================================================================

    public function get_packing_requests($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'ybt_tracking';
        // SECURITY FIX: Always use prepare() for defense-in-depth
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT batch_id, user_id, username, COUNT(*) as item_count, SUM(weight_kg) as total_weight, MAX(date_packing_requested) as date_requested, MAX(shipping_company_name) as shipping_company_name FROM {$table} WHERE batch_id IS NOT NULL AND batch_id != '' AND status = %s GROUP BY batch_id ORDER BY date_requested DESC LIMIT %d",
            'packing_in_progress', 50
        ), ARRAY_A);
        return rest_ensure_response(array('success' => true, 'data' => array('requests' => $items)));
    }

    public function get_batch_cartons($request) {
        global $wpdb;
        $batch_id = $request->get_param('id');
        $table = $wpdb->prefix . 'ybt_tracking';
        $cartons = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_cartons WHERE batch_id = %s ORDER BY carton_number ASC",
            $batch_id
        ), ARRAY_A);

        // Also fetch all tracking items in this batch
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE batch_id = %s ORDER BY date_added DESC",
            $batch_id
        ), ARRAY_A);

        // Ensure integer types for Android compatibility
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['user_id'] = (int) $item['user_id'];
            $item['item_count'] = (int) $item['item_count'];
        }

        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'cartons' => $cartons ?: array(),
                'items' => $items ?: array()
            )
        ));
    }

    public function save_batch_cartons($request) {
        global $wpdb;
        $batch_id = $request->get_param('id');
        $params = $request->get_json_params();
        $cartons = $params['cartons'] ?? array();

        $wpdb->delete($wpdb->prefix . 'ybt_cartons', array('batch_id' => $batch_id));

        foreach ($cartons as $index => $carton) {
            $wpdb->insert($wpdb->prefix . 'ybt_cartons', array(
                'batch_id' => $batch_id,
                'carton_number' => $index + 1,
                'weight_kg' => (float) ($carton['weight'] ?? 0),
                'payment_amount' => (float) ($carton['amount'] ?? 0),
                'payment_currency' => sanitize_text_field($carton['currency'] ?? 'CNY'),
                'date_created' => current_time('mysql')
            ));
        }

        return rest_ensure_response(array('success' => true, 'data' => array('message' => count($cartons) . ' cartons saved')));
    }

    // =========================================================================
    // CHAT
    // =========================================================================

    public function get_chat_users($request) {
        global $wpdb;
        // SECURITY FIX: Use prepare() even for queries with no user input
        $users = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT u.ID as user_id, u.user_login as username,
                (SELECT COUNT(*) FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID AND is_read = 0 AND is_admin = 0) as unread_count,
                (SELECT MAX(date_created) FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID) as last_message
             FROM {$wpdb->users} u
             INNER JOIN {$wpdb->prefix}ybt_chat c ON u.ID = c.user_id
             ORDER BY last_message DESC"
        ), ARRAY_A);
        return rest_ensure_response(array('success' => true, 'data' => array('users' => $users)));
    }

    public function get_chat_messages($request) {
        global $wpdb;
        $user_id = $request->get_param('user_id');
        $messages = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ybt_chat WHERE user_id = %d ORDER BY date_created ASC", $user_id), ARRAY_A);
        return rest_ensure_response(array('success' => true, 'data' => array('messages' => $messages)));
    }

    public function send_chat_message($request) {
        global $wpdb;
        $user_id = $request->get_param('user_id');
        $params = $request->get_json_params();
        $message = sanitize_textarea_field($params['message'] ?? '');

        if (empty($message)) return new WP_Error('missing_data', 'Message required', array('status' => 400));

        $user = get_userdata($user_id);
        if (!$user) return new WP_Error('not_found', 'User not found', array('status' => 404));

        $wpdb->insert($wpdb->prefix . 'ybt_chat', array('user_id' => $user_id, 'username' => $user->user_login, 'message' => $message, 'is_admin' => 1, 'is_read' => 0, 'date_created' => current_time('mysql')));
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Message sent')));
    }

    // =========================================================================
    // WAREHOUSE
    // =========================================================================

    public function get_warehouse_settings($request) {
        global $wpdb;
        // SECURITY FIX: Use prepare() for defense-in-depth
        $warehouse = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_warehouse_settings WHERE shipping_type = %s AND is_active = %d ORDER BY date_created DESC LIMIT %d",
            'air', 1, 1
        ), ARRAY_A);
        return rest_ensure_response(array('success' => true, 'data' => $warehouse ?: array()));
    }

    public function update_warehouse_address($request) {
        global $wpdb;
        $params = $request->get_json_params();
        $address = sanitize_textarea_field($params['address'] ?? '');
        if (empty($address)) return new WP_Error('missing_data', 'Address required', array('status' => 400));

        $table = $wpdb->prefix . 'ybt_warehouse_settings';
        // SECURITY FIX: Use prepare() for defense-in-depth
        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} ORDER BY id DESC LIMIT %d", 1));
        $data = array('address' => $address, 'is_active' => 1, 'date_created' => current_time('mysql'));

        if ($existing_id) { $wpdb->update($table, $data, array('id' => $existing_id)); }
        else { $wpdb->insert($table, $data); }

        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Warehouse updated')));
    }

    // =========================================================================
    // SETTINGS - ALERT/POPUP
    // =========================================================================

    public function get_alert_settings($request) {
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'popup_enabled' => (bool) get_option('ybt_popup_enabled', 0),
                'popup_message' => get_option('ybt_popup_message', ''),
                'popup_image' => get_option('ybt_popup_image', ''),
            )
        ));
    }

    public function update_alert_settings($request) {
        $params = $request->get_json_params();
        if (isset($params['popup_enabled'])) update_option('ybt_popup_enabled', $params['popup_enabled'] ? 1 : 0);
        if (isset($params['popup_message'])) update_option('ybt_popup_message', wp_kses_post($params['popup_message']));
        if (isset($params['popup_image'])) update_option('ybt_popup_image', esc_url_raw($params['popup_image']));
        if (isset($params['remove_popup_image']) && $params['remove_popup_image']) {
            update_option('ybt_popup_image', '');
        }
        if (function_exists('ybt_cache')) ybt_cache()->flush_group('dashboard');
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Alert settings saved')));
    }

    // =========================================================================
    // SETTINGS - EMAIL
    // =========================================================================

    public function get_email_settings($request) {
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'from_name' => get_option('ybt_email_from_name', ''),
                'from_email' => get_option('ybt_email_from_email', ''),
                'enable_notifications' => (bool) get_option('ybt_email_notifications_enabled', 0),
            )
        ));
    }

    public function update_email_settings($request) {
        $params = $request->get_json_params();
        if (isset($params['from_name'])) update_option('ybt_email_from_name', sanitize_text_field($params['from_name']));
        if (isset($params['from_email'])) {
            $clean = sanitize_email($params['from_email']);
            if (!empty($params['from_email']) && empty($clean)) {
                return new WP_Error('invalid_email', 'Invalid email address', array('status' => 400));
            }
            update_option('ybt_email_from_email', $clean);
        }
        if (isset($params['enable_notifications'])) update_option('ybt_email_notifications_enabled', $params['enable_notifications'] ? 1 : 0);
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Email settings saved')));
    }

    // =========================================================================
    // SETTINGS - SMS
    // =========================================================================

    public function get_sms_settings($request) {
        $api_key = get_option('ybt_sms_api_key', '');
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'api_url' => get_option('ybt_sms_api_url', ''),
                'api_key_set' => !empty($api_key),
                'sender_id' => get_option('ybt_sms_sender_id', ''),
            )
        ));
    }

    public function update_sms_settings($request) {
        $params = $request->get_json_params();
        if (isset($params['api_url'])) update_option('ybt_sms_api_url', esc_url_raw($params['api_url']));
        // Only update API key if it's a real key (not masked/empty placeholder)
        if (isset($params['api_key']) && !empty($params['api_key']) && strpos($params['api_key'], '****') === false) {
            update_option('ybt_sms_api_key', sanitize_text_field($params['api_key']));
        }
        if (isset($params['sender_id'])) update_option('ybt_sms_sender_id', sanitize_text_field($params['sender_id']));
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'SMS settings saved')));
    }

    // =========================================================================
    // SETTINGS - SECURITY
    // =========================================================================

    public function get_security_settings($request) {
        $display_key = get_option('ybt_api_key_display', '');
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'api_key_display' => $display_key,
                'ip_whitelist' => get_option('ybt_api_key_whitelist', ''),
            )
        ));
    }

    public function update_security_settings($request) {
        $params = $request->get_json_params();
        if (isset($params['ip_whitelist'])) {
            $ips = array_filter(array_map('trim', explode(',', $params['ip_whitelist'])));
            foreach ($ips as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    return new WP_Error('invalid_ip', 'Invalid IP: ' . $ip, array('status' => 400));
                }
            }
            update_option('ybt_api_key_whitelist', implode(', ', $ips));
        }
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Security settings saved')));
    }

    public function rotate_api_key($request) {
        if (!function_exists('ybt_encryption')) {
            return new WP_Error('not_available', 'Encryption engine not loaded', array('status' => 500));
        }
        $encryption = ybt_encryption();
        $new_api_key = $encryption->generate_api_key();
        $new_hash = $encryption->hash_api_key($new_api_key);
        $display_key = substr($new_api_key, 0, 8) . '****';
        update_option('ybt_api_key_hash', $new_hash);
        update_option('ybt_api_key_display', $display_key);
        if (function_exists('ybt_log_security_event')) {
            ybt_log_security_event('API_KEY_ROTATED', array('user_id' => $this->get_admin_user_id(), 'ip' => function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : ''));
        }
        return rest_ensure_response(array('success' => true, 'data' => array('new_key' => $new_api_key, 'display' => $display_key)));
    }

    // =========================================================================
    // SETTINGS - ROLE PERMISSIONS
    // =========================================================================

    public function get_role_permissions($request) {
        $mapping = get_option('ybt_permission_mapping', array());
        return rest_ensure_response(array('success' => true, 'data' => array('mapping' => $mapping)));
    }

    public function update_role_permissions($request) {
        $params = $request->get_json_params();
        $mapping = $params['mapping'] ?? array();
        $allowed_caps = array('dashboard', 'packing', 'reports', 'settings');
        $allowed_roles = array('editor', 'author', 'contributor', 'subscriber');
        $final = array();
        foreach ($mapping as $cap => $roles) {
            if (!in_array($cap, $allowed_caps)) continue;
            $safe = array();
            foreach ((array) $roles as $role) {
                if (in_array($role, $allowed_roles)) $safe[] = $role;
            }
            $final[$cap] = $safe;
        }
        update_option('ybt_permission_mapping', $final);
        return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Permissions updated')));
    }

    // =========================================================================
    // MESSAGES / ANNOUNCEMENTS
    // =========================================================================

    public function get_messages($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'ybt_admin_messages';
        if (function_exists('ybt_table_exists') && !ybt_table_exists($table)) {
            return rest_ensure_response(array('success' => true, 'data' => array('items' => array())));
        }
        $items = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY date_created DESC LIMIT %d", 50), ARRAY_A);
        return rest_ensure_response(array('success' => true, 'data' => array('items' => $items ?: array())));
    }

    public function add_message($request) {
        global $wpdb;
        $params = $request->get_json_params();
        $message = wp_kses_post($params['message'] ?? '');
        $video_url = esc_url_raw($params['video_url'] ?? '');
        $image_url = esc_url_raw($params['image_url'] ?? '');
        if (empty($message)) return new WP_Error('missing_data', 'Message required', array('status' => 400));
        $table = $wpdb->prefix . 'ybt_admin_messages';
        if (function_exists('ybt_table_exists') && !ybt_table_exists($table)) {
            return new WP_Error('db_error', 'Messages table not found', array('status' => 500));
        }
        $result = $wpdb->insert($table, array('message' => $message, 'video_url' => $video_url, 'image_url' => $image_url, 'date_created' => current_time('mysql')));
        if ($result) {
            if (function_exists('ybt_cache')) ybt_cache()->flush_group('dashboard');
            return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Message added', 'id' => $wpdb->insert_id)));
        }
        return new WP_Error('db_error', 'Failed to add message', array('status' => 500));
    }

    public function delete_message($request) {
        global $wpdb;
        $id = absint($request->get_param('id'));
        if (!$id) return new WP_Error('missing_data', 'Message ID required', array('status' => 400));
        $table = $wpdb->prefix . 'ybt_admin_messages';
        if (function_exists('ybt_table_exists') && !ybt_table_exists($table)) {
            return new WP_Error('db_error', 'Messages table not found', array('status' => 500));
        }
        $result = $wpdb->delete($table, array('id' => $id));
        if ($result) {
            if (function_exists('ybt_cache')) ybt_cache()->flush_group('dashboard');
            return rest_ensure_response(array('success' => true, 'data' => array('message' => 'Message deleted')));
        }
        return new WP_Error('db_error', 'Failed to delete message', array('status' => 500));
    }

    // =========================================================================
    // EXPORT
    // =========================================================================

    public function export_data($request) {
        global $wpdb;
        $params = $request->get_json_params();
        $type = sanitize_text_field($params['type'] ?? 'tracking');
        $status = sanitize_text_field($params['status'] ?? 'all');

        $where = '1=1';
        $p = array();
        if ($status && $status !== 'all') { $where .= ' AND status = %s'; $p[] = $status; }

        if ($type === 'tracking') {
            $items = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE $where ORDER BY date_added DESC LIMIT 1000", $p), ARRAY_A);
            return rest_ensure_response(array('success' => true, 'data' => array('type' => 'tracking', 'count' => count($items), 'items' => $items)));
        } elseif ($type === 'users') {
            $users = get_users(array('number' => 200));
            $data = array_map(function($u) { return array('id' => $u->ID, 'username' => $u->user_login, 'custom_id' => get_user_meta($u->ID, 'ybt_custom_user_id', true)); }, $users);
            return rest_ensure_response(array('success' => true, 'data' => array('type' => 'users', 'count' => count($data), 'items' => $data)));
        }

        return new WP_Error('invalid_type', 'Invalid export type', array('status' => 400));
    }
}

// Initialize - only if not already initialized
if (!has_action('rest_api_init', array(YBT_Admin_REST_API::instance(), 'register_routes'))) {
    YBT_Admin_REST_API::instance();
}

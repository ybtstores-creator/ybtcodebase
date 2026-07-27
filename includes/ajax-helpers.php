<?php
/**
* YBT AJAX Helpers
* Shared security, validation, and token functions
*/
if (!defined('ABSPATH')) {
    exit;
}

/**
* Validate file upload for security
*/
if (!function_exists('ybt_validate_uploaded_file')) {
    function ybt_validate_uploaded_file($file) {
        if (!isset($file['error']) || is_array($file['error'])) {
            return false;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            return false;
        }
        $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'webp');
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed_types, true)) {
            return false;
        }
        return true;
    }
}

/**
 * Verify a provided API key against the stored hash.
 *
 * Uses bcrypt via YBT_Encryption::verify_api_key() / wp_check_password().
 * Falls back to legacy SHA-256 comparison only when the stored value is a
 * 64-char hex digest (pre-bcrypt migration). Never re-hash with bcrypt and
 * compare via hash_equals — bcrypt is salted and will never match.
 *
 * @param string      $api_key     Plaintext API key from the request
 * @param string|null $stored_hash Optional stored hash; defaults to ybt_api_key_hash option
 * @return bool
 */
if (!function_exists('ybt_verify_stored_api_key')) {
    function ybt_verify_stored_api_key($api_key, $stored_hash = null) {
        if (empty($api_key) || !is_string($api_key)) {
            return false;
        }
        if ($stored_hash === null) {
            $stored_hash = get_option('ybt_api_key_hash');
        }
        if (empty($stored_hash) || !is_string($stored_hash)) {
            return false;
        }

        // Preferred: bcrypt / phpass verification
        if (function_exists('ybt_encryption')) {
            if (ybt_encryption()->verify_api_key($api_key, $stored_hash)) {
                return true;
            }
        } elseif (function_exists('wp_check_password') && wp_check_password($api_key, $stored_hash)) {
            return true;
        }

        // Legacy: raw SHA-256 hex (64 chars) from older plugin versions
        if (preg_match('/^[a-f0-9]{64}$/i', $stored_hash)) {
            return hash_equals(strtolower($stored_hash), hash('sha256', $api_key));
        }

        return false;
    }
}

/**
 * Redact a license key for API responses (keep first/last 4 chars).
 *
 * @param string $key Full license key
 * @return string
 */
if (!function_exists('ybt_redact_license_key')) {
    function ybt_redact_license_key($key) {
        if (empty($key) || !is_string($key)) {
            return '';
        }
        $len = strlen($key);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($key, 0, 4) . str_repeat('*', 8) . substr($key, -4);
    }
}

/**
* Rate limiting helper using Transients
* NOTE: The full-featured version of ybt_check_rate_limit with user+IP tracking
* and security logging is defined later in this file. This simplified version
* was removed to avoid overwriting the enhanced version.
*/

/**
* Clear rate limit for a given action
*
* SECURITY FIX (AUDIT-M3): Updated to use the same key prefix format as
* ybt_check_rate_limit() ('ybt_rl_trans_' instead of 'ybt_rl_'). The old
* prefix would not clear the newly formatted keys.
*/
if (!function_exists('ybt_clear_rate_limit')) {
    function ybt_clear_rate_limit($action) {
        $ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '0.0.0.0';
        $user_id = get_current_user_id();
        $identifier = $user_id > 0 ? 'user_' . $user_id : 'ip_' . md5($ip);
        $transient_key = 'ybt_rl_trans_' . md5($action . '_' . $identifier);
        delete_transient($transient_key);

        // Also clear object cache version if external cache is in use
        if (wp_using_ext_object_cache()) {
            $cache_key = 'ybt_rl_cache_' . md5($action . '_' . $identifier);
            wp_cache_delete($cache_key, 'ybt_rate_limit');
        }
    }
}

/**
* Get client IP securely (PHP 8.0+ compatible)
* FIXED: Removed deprecated FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
*/
if (!function_exists('ybt_get_client_ip')) {
    function ybt_get_client_ip() {
        // SECURITY FIX: Only trust REMOTE_ADDR to prevent IP spoofing attacks
        // Proxy headers can be easily forged by attackers
        if (!empty($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
            $candidate = trim($_SERVER['REMOTE_ADDR']);
            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                return sanitize_text_field($candidate);
            }
        }
        return '0.0.0.0';
    }
}

/**
* Get secure JWT secret key
*/
if (!function_exists('ybt_get_jwt_secret_key')) {
    function ybt_get_jwt_secret_key() {
        if (getenv('YBT_JWT_SECRET_KEY')) {
            return getenv('YBT_JWT_SECRET_KEY');
        }
        if (defined('YBT_JWT_SECRET_KEY')) {
            return YBT_JWT_SECRET_KEY;
        }
        if (defined('AUTH_KEY')) {
            return AUTH_KEY;
        }
        $stored_key = get_option('ybt_jwt_secret_key');
        if ($stored_key) {
            return $stored_key;
        }
        // SECURITY FIX (L4): FAIL HARD — do not auto-generate and silently store
        // a key. An auto-generated key means all existing tokens are invalidated
        // on every request if the option is not persisted, and worse, a missing
        // key should be an explicit configuration error, not a silent fallback.
        // Admins must define YBT_JWT_SECRET_KEY in wp-config.php or set the env var.
        //
        // SECURITY FIX (AUDIT-L2): Use security logging instead of raw error_log.
        // error_log() can leak system state to publicly accessible debug log files.
        if (function_exists('ybt_log_security_event')) {
            ybt_log_security_event('JWT_SECRET_MISSING', array(
                'message' => 'No JWT secret key configured. Define YBT_JWT_SECRET_KEY or set the env var.',
                'file'    => 'ajax-helpers.php',
                'line'    => __LINE__
            ));
        }
        return false;
    }
}

/**
* JWT Token Functions
*/
if (!function_exists('ybt_base64url_encode')) {
    function ybt_base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('ybt_base64url_decode')) {
    function ybt_base64url_decode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}

if (!function_exists('ybt_generate_mobile_token')) {
    function ybt_generate_mobile_token($user_id, $expiry_days = 7) {
        // SECURITY FIX: Reduced default expiry from 90 days to 7 days
        if (class_exists('YBT_API_Helper')) {
            return YBT_API_Helper::generate_token($user_id, $expiry_days);
        }
        $header = ybt_base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload = ybt_base64url_encode(json_encode([
            'user_id' => $user_id,
            'iat' => time(),
            'exp' => time() + ($expiry_days * 86400)
        ]));
        $secret = ybt_get_jwt_secret_key();
        // SECURITY FIX (L4): Fail closed if no secret key is configured
        // SECURITY FIX (AUDIT-L2): Use security logging instead of raw error_log
        if (empty($secret) || !is_string($secret)) {
            if (function_exists('ybt_log_security_event')) {
                ybt_log_security_event('JWT_GENERATION_FAILED', array(
                    'reason' => 'no_secret_key',
                    'file'   => 'ajax-helpers.php',
                    'line'   => __LINE__
                ));
            }
            return false;
        }
        $signature = ybt_base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
        return "$header.$payload.$signature";
    }
}
/**
 * Robustly retrieve token from request (Post, Get, or Authorization Header)
 */
if (!function_exists('ybt_get_request_token')) {
    function ybt_get_request_token() {
        $token = '';
        
        // 1. Check POST body token (for backwards-compat mobile clients)
        if (!empty($_POST['token'])) {
            $token = $_POST['token'];
        }
        // SECURITY FIX (W-M2): Removed $_GET['token'] path. 7-day bearer tokens
        // in URLs leak via Referer headers, browser history, and server logs.
        
        // 2. Check Authorization Header (Standard JWT flow)
        if (empty($token)) {
            $auth_header = '';
            if (isset($_SERVER['Authorization'])) {
                $auth_header = $_SERVER['Authorization'];
            } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
                $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
            } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                // Common on Apache servers that strip the Authorization header
                $auth_header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            } elseif (function_exists('getallheaders')) {
                $all_headers = getallheaders();
                if (isset($all_headers['Authorization'])) {
                    $auth_header = $all_headers['Authorization'];
                } elseif (isset($all_headers['authorization'])) {
                    $auth_header = $all_headers['authorization'];
                }
            }
            
            if (!empty($auth_header) && preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
                $token = $matches[1];
            }
        }
        
        return sanitize_text_field(trim($token));
    }
}

if (!function_exists('ybt_validate_mobile_token')) {
    function ybt_validate_mobile_token($token = '') {
        // Automatically fetch token if not provided or empty
        if (empty($token)) {
            $token = ybt_get_request_token();
        }
        
        if (empty($token)) return false;

        // Use API Helper if available for centralized logic
        if (class_exists('YBT_API_Helper')) {
            return YBT_API_Helper::validate_token_string($token);
        }
        
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        list($header, $payload, $signature) = $parts;
        $secret = ybt_get_jwt_secret_key();
        // SECURITY FIX (L4): Fail closed if no secret key is configured
        // SECURITY FIX (AUDIT-L2): Use security logging instead of raw error_log
        if (empty($secret) || !is_string($secret)) {
            if (function_exists('ybt_log_security_event')) {
                ybt_log_security_event('JWT_VALIDATION_FAILED', array(
                    'reason' => 'no_secret_key',
                    'file'   => 'ajax-helpers.php',
                    'line'   => __LINE__
                ));
            }
            return false;
        }
        $valid_signature = ybt_base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
        if (!hash_equals($signature, $valid_signature)) return false;
        $payload_data = json_decode(ybt_base64url_decode($payload), true);
        if (!$payload_data || (isset($payload_data['exp']) && time() > $payload_data['exp'])) {
            return false;
        }
        return $payload_data;
    }
}

if (!function_exists('ybt_smart_format_address')) {
    function ybt_smart_format_address($address, $custom_user_id = '') {
        if (empty($address)) return '';
        if (!empty($custom_user_id) && $custom_user_id !== 'Pending') {
            $placeholders = ['{USER_ID}', '{YBT_ID}', '{ID}', '{user_id}', '{ybt_id}', '{id}'];
            $address = str_replace($placeholders, esc_html($custom_user_id), $address);
        }
        return $address;
    }
}

/**
* Check if a table exists securely and efficiently
*
* SECURITY FIX (AUDIT-L1): Reduced TTL from 3600s to 60s. The previous 1-hour
* TTL could cause false-negative table-not-found errors for up to an hour
* after plugin upgrades that create new tables. 60 seconds provides a good
* balance between performance and freshness.
*/
if (!function_exists('ybt_table_exists')) {
    function ybt_table_exists($table_name) {
        global $wpdb;
        $cache_key = 'ybt_table_exists_' . md5($table_name);
        $exists = wp_cache_get($cache_key, 'ybt_db');
        if ($exists === false) {
            $exists = ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) === $table_name);
            wp_cache_set($cache_key, $exists, 'ybt_db', 60);
        }
        return $exists;
    }
}

/**
* Security event logging
* IMPORTANT: This is the canonical ybt_log_security_event() definition.
* It always logs to file regardless of WP_DEBUG (production-safe).
* Do NOT add a duplicate definition in class-ybt-logger.php — the logger's
* version was previously gated behind WP_DEBUG, causing security events to
* be silently dropped in production.
*/
if (!function_exists('ybt_log_security_event')) {
    function ybt_log_security_event($event, $details = array()) {
        // SECURITY FIX: Always log security events regardless of WP_DEBUG
        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'event' => $event,
            'ip' => ybt_get_client_ip(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : 'unknown',
            'details' => $details
        );
        // SECURITY FIX (AUDIT-C1): Store log in uploads directory with .htaccess protection
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/ybt-logs';
        $log_file = $log_dir . '/ybt-security.log';
        $htaccess_file = $log_dir . '/.htaccess';

        // Create log directory if it doesn't exist
        if (!is_dir($log_dir)) {
            wp_mkdir_p($log_dir);
        }

        // Protect the log directory with .htaccess (deny all)
        if (!file_exists($htaccess_file)) {
            file_put_contents($htaccess_file, "<IfModule mod_autoindex.c>\nOptions -Indexes\n</IfModule>\n<FilesMatch '\\.(log)$'>\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n</FilesMatch>", LOCK_EX);
        }

        // Implement log rotation: keep files under 10MB, rotate daily
        if (file_exists($log_file) && filesize($log_file) > 10 * 1024 * 1024) {
            $rotate_to = $log_file . '.' . date('Y-m-d-Hi') . '.old';
            rename($log_file, $rotate_to);
            // Keep only last 30 rotated logs
            $old_logs = glob($log_file . '.*.old');
            if (is_array($old_logs) && count($old_logs) > 30) {
                usort($old_logs, 'strnatcmp');
                $to_delete = array_slice($old_logs, 0, count($old_logs) - 30);
                foreach ($to_delete as $old) {
                    @unlink($old);
                }
            }
        }

        if (is_writable($log_dir) || (file_exists($log_file) && is_writable($log_file))) {
            file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
        }
    }
}

/**
* Clear output buffers for clean JSON
*/
if (!function_exists('ybt_clear_output_buffers')) {
    function ybt_clear_output_buffers() {
        while (ob_get_level()) ob_end_clean();
    }
}

/**
 * Calculate security score based on various factors.
 *
 * Kept as a global function since it's a pure utility with no side effects.
 * Used by YBT_Settings_Ajax::handle_check_security().
 */
if (!function_exists('calculate_security_score')) {
    function calculate_security_score($failed_logins, $suspicious_ips, $rate_limited_ips) {
        $score = 100;
        if ($failed_logins > 50) {
            $score -= 30;
        } elseif ($failed_logins > 20) {
            $score -= 15;
        } elseif ($failed_logins > 10) {
            $score -= 5;
        }
        $score -= min($suspicious_ips * 5, 25);
        $score -= min($rate_limited_ips * 3, 15);
        return max(0, min(100, $score));
    }
}

/* ───────────────────────────────────────────────────────────────────────
 * NOTE: The 9 AJAX handlers that were previously defined here have been
 * consolidated into YBT_Settings_Ajax (class-ybt-settings-ajax.php).
 * That class follows the YBT_Ajax_Handler pattern for consistency with
 * YBT_Tracking_Ajax and YBT_Auth_Ajax.
 * ─────────────────────────────────────────────────────────────────────── */

/**
 * ==============================================================================
 * SHARED: Tracking Status Counts
 * ==============================================================================
 */

/**
 * Get tracking status counts in a single query.
 * Replaces multiple separate COUNT(*) queries with one grouped query.
 *
 * @param string $where   Additional WHERE clause (without WHERE keyword)
 * @param array  $params  Parameters for the WHERE clause (passed to wpdb->prepare)
 * @return array Associative array of status => count, plus 'total'
 */
if (!function_exists('ybt_get_tracking_status_counts')) {
    function ybt_get_tracking_status_counts($where = '1=1', $params = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'ybt_tracking';

        $valid_statuses = array('not_received', 'received', 'packing_in_progress', 'packed', 'completed');
        $case_statements = array();
        foreach ($valid_statuses as $status) {
            $case_statements[] = "SUM(CASE WHEN status = '{$status}' THEN 1 ELSE 0 END) AS {$status}";
        }
        $case_sql = implode(', ', $case_statements);

        $sql = "SELECT COUNT(*) AS total, {$case_sql} FROM {$table} WHERE {$where}";

        $row = $wpdb->get_row($wpdb->prepare($sql, $params), ARRAY_A);

        if (!$row) {
            $result = array('total' => 0);
            foreach ($valid_statuses as $status) {
                $result[$status] = 0;
            }
            return $result;
        }

        $result = array(
            'total' => (int) $row['total'],
        );
        foreach ($valid_statuses as $status) {
            $result[$status] = (int) ($row[$status] ?? 0);
        }
        return $result;
    }
}

/**
 * Get per-user tracking status counts in a single query.
 * Replaces 4-5 separate per-user COUNT(*) queries.
 *
 * @param int    $user_id  The user ID
 * @param string $username The user's login name (for username-based matching)
 * @return array Associative array of status => count
 */
if (!function_exists('ybt_get_user_tracking_status_counts')) {
    function ybt_get_user_tracking_status_counts($user_id, $username = '') {
        $where = '(user_id = %d OR username = %s)';
        $params = array($user_id, $username);
        return ybt_get_tracking_status_counts($where, $params);
    }
}

/**
 * ==============================================================================
 * SHARED: User Registration & Customer Lookup
 * ==============================================================================
 */

/**
 * Generate the next sequential YBT custom user ID (e.g. YBT0001).
 * Used by all registration paths (web AJAX, mobile AJAX, REST API).
 *
 * @return string The new custom user ID (e.g. 'YBT0012')
 */
if (!function_exists('ybt_generate_custom_user_id')) {
    function ybt_generate_custom_user_id() {
        global $wpdb;
        $max_id = $wpdb->get_var(
            "SELECT MAX(CAST(SUBSTRING(meta_value, 4) AS UNSIGNED)) FROM {$wpdb->usermeta} WHERE meta_key = 'ybt_custom_user_id'"
        );
        $next_id = 'YBT' . str_pad(($max_id ? intval($max_id) + 1 : 1), 4, '0', STR_PAD_LEFT);
        return $next_id;
    }
}

/**
 * Validate input and create a new WordPress user.
 * Single source of truth for registration validation across web + mobile + REST.
 *
 * Uses the strictest validation rules from all three callers:
 *   - Username: 3-60 chars, alphanumeric + underscore only
 *   - Password: minimum 6 characters
 *   - Email: must be valid
 *
 * @param string $username       Sanitized username
 * @param string $email          Sanitized email
 * @param string $password       Plain-text password
 * @param string $mobile_number  Optional mobile number to save as user meta
 * @return int|WP_Error          WordPress user ID on success, WP_Error on failure
 */
if (!function_exists('ybt_register_new_user')) {
    function ybt_register_new_user($username, $email, $password, $mobile_number = '') {
        // --- Validate required fields ---
        if (empty($username) || empty($email) || empty($password)) {
            return new WP_Error('missing_fields', 'All fields are required');
        }

        // --- Validate email ---
        if (!is_email($email)) {
            return new WP_Error('invalid_email', 'Invalid email address');
        }

        // --- Validate username length (strictest: 3-60 chars) ---
        if (strlen($username) < 3 || strlen($username) > 60) {
            return new WP_Error('invalid_username_length', 'Username must be between 3 and 60 characters');
        }

        // --- Validate username format (letters, numbers, underscores only) ---
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return new WP_Error('invalid_username_format', 'Username can only contain letters, numbers, and underscores');
        }

        // --- Validate password strength (minimum 6 chars) ---
        // SECURITY FIX: Standardize minimum password length to 8 characters
        if (strlen($password) < 8) {
            return new WP_Error('weak_password', 'Password must be at least 8 characters long');
        }

        // --- Check uniqueness ---
        if (username_exists($username)) {
            return new WP_Error('username_taken', 'Username already exists');
        }

        if (email_exists($email)) {
            return new WP_Error('email_taken', 'Email already exists');
        }

        // --- Create user ---
        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            return $user_id;
        }

        // --- Set default role ---
        $user = new WP_User($user_id);
        $user->set_role('subscriber');

        // --- Save optional meta ---
        if (!empty($mobile_number)) {
            update_user_meta($user_id, 'ybt_mobile_number', $mobile_number);
        }

        // --- Assign custom YBT user ID ---
        $next_id = ybt_generate_custom_user_id();
        update_user_meta($user_id, 'ybt_custom_user_id', $next_id);

        return $user_id;
    }
}

/**
 * Look up users by username or display_name (partial match).
 * Single source of truth for customer lookup across AJAX + REST.
 *
 * @param string $search_term  Partial username or display name to search for
 * @return array               Array of user data arrays
 */
if (!function_exists('ybt_customer_lookup_users')) {
    function ybt_customer_lookup_users($search_term) {
        $users = get_users(array(
            'search'         => '*' . $search_term . '*',
            'search_columns' => array('user_login', 'display_name'),
            'number'         => 10,
        ));

        $results = array();
        foreach ($users as $user) {
            $custom_user_id = get_user_meta($user->ID, 'ybt_custom_user_id', true);
            $phone   = get_user_meta($user->ID, 'billing_phone', true);
            $address = get_user_meta($user->ID, 'billing_address_1', true);
            $city    = get_user_meta($user->ID, 'billing_city', true);

            $results[] = array(
                'id'             => $user->ID,
                'username'       => $user->user_login,
                'display_name'   => $user->display_name,
                'email'          => $user->user_email,
                'custom_user_id' => $custom_user_id ?: '',
                'phone'          => $phone ?: '',
                'address'        => $address ?: '',
                'city'           => $city ?: '',
            );
        }

        return $results;
    }
}

/**
 * ==============================================================================
 * SECURITY: Encryption Functions for Sensitive Data
 * ==============================================================================
 */

/**
 * Get encryption key from WordPress salts
 * Uses WordPress AUTH_KEY for consistent encryption
 * 
 * @return string Encryption key
 */
function ybt_get_encryption_key() {
    $key = defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth');
    return hash('sha256', $key, true);
}

/**
 * Get encryption IV (Initialization Vector)
 * Uses random IV for each encryption to prevent deterministic output.
 * The IV is prepended to the ciphertext and extracted during decryption.
 * 
 * @param bool $random Whether to generate a random IV (true) or derive one (legacy fallback)
 * @return string 16-byte IV
 */
function ybt_get_encryption_iv($random = true) {
    if ($random && function_exists('openssl_random_pseudo_bytes')) {
        return openssl_random_pseudo_bytes(16);
    }
    // Legacy deterministic fallback (for backward compatibility)
    return substr(hash('sha256', wp_salt('secure_auth')), 0, 16);
}

/**
 * Encrypt sensitive data
 * Uses AES-256-CBC encryption
 * 
 * @param string|array $data Data to encrypt (string or array)
 * @param string $context Context for IV generation (optional)
 * @return string|false Encrypted data (base64 encoded) or false on failure
 */
function ybt_encrypt_data($data, $context = 'ybt_sensitive') {
    if (!function_exists('openssl_encrypt')) {
        return false; // OpenSSL not available
    }
    
    $plaintext = is_array($data) ? wp_json_encode($data) : (string) $data;
    $key = ybt_get_encryption_key();
    $iv = ybt_get_encryption_iv(true); // Random IV for each encryption
    
    $encrypted = openssl_encrypt(
        $plaintext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );
    
    if ($encrypted === false) {
        return false;
    }
    
    // Prepend IV to ciphertext so it can be extracted during decryption
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt sensitive data
 * 
 * @param string $encrypted_data Encrypted data (base64 encoded)
 * @param string $context Context for IV generation (must match encryption context)
 * @param bool $return_array Whether to return as array (if JSON)
 * @return string|array|false Decrypted data or false on failure
 */
function ybt_decrypt_data($encrypted_data, $context = 'ybt_sensitive', $return_array = false) {
    if (!function_exists('openssl_decrypt')) {
        return false;
    }

    $encrypted = base64_decode($encrypted_data, true);
    if ($encrypted === false || strlen($encrypted) < 16) {
        return false;
    }
    
    // Extract the random IV from the first 16 bytes
    $iv = substr($encrypted, 0, 16);
    $ciphertext = substr($encrypted, 16);
    
    $key = ybt_get_encryption_key();
    
    $decrypted = openssl_decrypt(
        $ciphertext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );
    
    if ($decrypted === false) {
        return false;
    }
    
    if ($return_array) {
        $decoded = json_decode($decrypted, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $decrypted;
    }
    
    return $decrypted;
}

/**
 * Save encrypted option
 * 
 * @param string $option_name Option name
 * @param mixed $value Value to encrypt and save
 * @return bool Success status
 */
function ybt_update_encrypted_option($option_name, $value) {
    $encrypted = ybt_encrypt_data($value, 'ybt_option_' . $option_name);
    if ($encrypted === false) {
        return false;
    }
    return update_option($option_name, $encrypted);
}

/**
 * Get decrypted option
 * 
 * @param string $option_name Option name
 * @param mixed $default Default value if decryption fails
 * @return mixed Decrypted value or default
 */
function ybt_get_encrypted_option($option_name, $default = false) {
    $encrypted = get_option($option_name, '');
    if (empty($encrypted)) {
        return $default;
    }
    
    $decrypted = ybt_decrypt_data($encrypted, 'ybt_option_' . $option_name);
    return ($decrypted !== false) ? $decrypted : $default;
}

/**
 * Sanitize and validate API key
 * 
 * @param string $api_key API key to validate
 * @return string|false Sanitized API key or false if invalid
 */
function ybt_sanitize_api_key($api_key) {
    $api_key = trim(sanitize_text_field($api_key));
    
    // API keys should be alphanumeric with possible dashes/underscores
    if (!preg_match('/^[a-zA-Z0-9_-]{16,}$/', $api_key)) {
        return false;
    }
    
    return $api_key;
}

/**
 * ==============================================================================
 * SECURITY: Enhanced Rate Limiting
 * ==============================================================================
 */

/**
 * Enhanced rate limiting with IP + user tracking.
 *
 * Delegates to YBT_Security_Module::check_rate_limit() as the single source
 * of truth for rate limiting across the plugin.
 *
 * @param string $action Action being rate limited
 * @param int $max_attempts Maximum attempts allowed
 * @param int $window_seconds Time window in seconds
 * @return bool True if allowed, false if rate limited
 */
function ybt_check_rate_limit($action = 'general', $max_attempts = 5, $window_seconds = 300) {
    // Delegate to the canonical implementation in YBT_Security_Module
    if (class_exists('YBT_Security_Module')) {
        return YBT_Security_Module::get_instance()->check_rate_limit($action, $max_attempts, $window_seconds);
    }

    // Fallback: minimal implementation if Security Module is not loaded
    $ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '0.0.0.0';
    $user_id = get_current_user_id();
    $identifier = $user_id > 0 ? 'user_' . $user_id : 'ip_' . md5($ip);
    $base_key = md5($action . '_' . $identifier);
    $transient_key = 'ybt_rl_trans_' . $base_key;

    $data = get_transient($transient_key);

    if ($data === false) {
        $data = array('attempts' => 1, 'first_attempt' => time(), 'ip' => $ip, 'user_id' => $user_id);
        set_transient($transient_key, $data, $window_seconds);
        return true;
    }

    if (time() - $data['first_attempt'] > $window_seconds) {
        $data = array('attempts' => 1, 'first_attempt' => time(), 'ip' => $ip, 'user_id' => $user_id);
        set_transient($transient_key, $data, $window_seconds);
        return true;
    }

    if ($data['attempts'] >= $max_attempts) {
        return false;
    }

    $data['attempts']++;
    set_transient($transient_key, $data, $window_seconds);
    return true;
}

/**
 * Verify tracking ownership for authorization
 * Prevents IDOR vulnerabilities by checking if current user owns the tracking item
 * 
 * @param int $tracking_id Tracking item ID
 * @return bool True if authorized, false otherwise
 */
if (!function_exists('ybt_verify_tracking_ownership')) {
    function ybt_verify_tracking_ownership($tracking_id) {
        global $wpdb;
        
        $tracking_id = intval($tracking_id);
        if ($tracking_id <= 0) {
            return false;
        }
        
        $item = $wpdb->get_row($wpdb->prepare(
            "SELECT user_id, username FROM {$wpdb->prefix}ybt_tracking WHERE id = %d",
            $tracking_id
        ));
        
        if (!$item) {
            return false;
        }
        
        // Admins can access all tracking items
        if (current_user_can('manage_options')) {
            return true;
        }
        
        // Check if current user owns this tracking item
        $current_user = wp_get_current_user();
        return ($item->user_id == get_current_user_id() || 
                $item->username == $current_user->user_login);
    }
}

/**
 * Safe output escaping helper
 * Provides consistent escaping for different contexts
 * 
 * @param mixed $value Value to escape
 * @param string $type Escape type: html, attr, url, js, int
 * @return string Escaped value safe for output
 */
if (!function_exists('ybt_safe_echo')) {
    function ybt_safe_echo($value, $type = 'html') {
        if (is_null($value)) {
            return '';
        }
        
        switch($type) {
            case 'attr':
                return esc_attr($value);
            case 'url':
                return esc_url($value);
            case 'js':
                return esc_js($value);
            case 'int':
                return intval($value);
            case 'float':
                return floatval($value);
            case 'textarea':
                return esc_textarea($value);
            default:
                return esc_html($value);
        }
    }
}

/**
 * Get rate limit status for an action
 * 
 * @param string $action Action to check
 * @param int $max_attempts Maximum attempts allowed
 * @param int $window_seconds Time window in seconds
 * @return array Rate limit status information
 */
function ybt_get_rate_limit_status($action = 'general', $max_attempts = 5, $window_seconds = 300) {
    $ip = function_exists('ybt_get_client_ip') ? ybt_get_client_ip() : '0.0.0.0';
    $user_id = get_current_user_id();
    $identifier = $user_id > 0 ? 'user_' . $user_id : 'ip_' . md5($ip);
    // SECURITY FIX (AUDIT-M3): Use consistent key prefix with ybt_check_rate_limit
    $transient_key = 'ybt_rl_trans_' . md5($action . '_' . $identifier);
    
    $data = get_transient($transient_key);
    
    if ($data === false) {
        return array(
            'attempts' => 0,
            'remaining' => $max_attempts,
            'reset_time' => time() + $window_seconds,
            'limited' => false
        );
    }
    
    $elapsed = time() - $data['first_attempt'];
    $reset_time = $data['first_attempt'] + $window_seconds;
    
    if ($elapsed > $window_seconds) {
        return array(
            'attempts' => 0,
            'remaining' => $max_attempts,
            'reset_time' => $reset_time,
            'limited' => false
        );
    }
    
    $remaining = max(0, $max_attempts - $data['attempts']);
    
    return array(
        'attempts' => $data['attempts'],
        'remaining' => $remaining,
        'reset_time' => $reset_time,
        'limited' => $remaining === 0
    );
}

/**
 * Rate limit middleware for AJAX requests
 * 
 * @param string $action Action name
 * @param int $max_attempts Maximum attempts
 * @param int $window_seconds Time window
 * @return bool|WP_Error True if allowed, WP_Error if limited
 */
function ybt_rate_limit_middleware($action = 'general', $max_attempts = 5, $window_seconds = 300) {
    if (!ybt_check_rate_limit($action, $max_attempts, $window_seconds)) {
        $status = ybt_get_rate_limit_status($action, $max_attempts, $window_seconds);
        $wait_time = max(0, $status['reset_time'] - time());
        
        return new WP_Error(
            'rate_limit_exceeded',
            sprintf('Too many requests. Please wait %d seconds before trying again.', $wait_time),
            array('retry_after' => $wait_time)
        );
    }
    return true;
}
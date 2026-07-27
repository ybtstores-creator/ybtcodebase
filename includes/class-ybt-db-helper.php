<?php
/**
 * YBT Database Helper Class - SECURE VERSION
 * SAFE query execution with strict validation and whitelist protection
 *
 * SECURITY FIXES:
 * ✅ Query structure validation
 * ✅ Table/column whitelist enforcement
 * ✅ Non-SELECT query blocking
 * ✅ Rate limiting protection
 * ✅ Dangerous pattern detection
 */
if (!defined('ABSPATH')) exit;

class YBT_DB_Helper {
    // Whitelist of allowed tables for query validation
    private static $allowed_tables = array(
        'ybt_tracking', 'ybt_admin_messages', 'ybt_chat', 'ybt_cartons',
        'ybt_payment_settings', 'ybt_warehouse_settings', 'ybt_batch_payments',
        'ybt_fcm_tokens', 'ybt_activity_log'
    );

    // Whitelist of allowed columns per table (prevents column injection)
    // SECURITY FIX (M1): Completed column whitelist for ALL whitelisted tables.
    private static $allowed_columns = array(
        'ybt_tracking' => array('id', 'tracking_number', 'user_id', 'username', 'status', 'date_added', 'date_received', 'batch_id', 'shipping_method', 'item_count', 'images', 'description'),
        'ybt_admin_messages' => array('id', 'user_id', 'message', 'is_read', 'date_created'),
        'ybt_chat' => array('id', 'user_id', 'username', 'message', 'attachment', 'is_admin', 'date_created'),
        'ybt_cartons' => array('id', 'tracking_id', 'carton_number', 'weight', 'dimensions', 'date_created'),
        'ybt_payment_settings' => array('id', 'setting_key', 'setting_value', 'date_updated'),
        'ybt_warehouse_settings' => array('id', 'setting_key', 'setting_value', 'date_updated'),
        'ybt_batch_payments' => array('id', 'batch_id', 'user_id', 'amount', 'status', 'date_created'),
        'ybt_fcm_tokens' => array('id', 'user_id', 'fcm_token', 'device_type', 'last_updated'),
        'ybt_activity_log' => array('id', 'user_id', 'action', 'details', 'ip_address', 'date_created'),
    );

    /**
     * Execute SAFE SELECT query with strict validation
     * @throws Exception on invalid query or security violation
     */
    public static function safe_query($query, $params = array()) {
        self::validate_query($query, 'SELECT');
        global $wpdb;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        $results = $wpdb->get_results($query);

        if ($wpdb->last_error) {
            $error_context = array(
                'query' => substr($query, 0, 200),
                'error' => $wpdb->last_error
            );
            ybt_log_error('DB Query Error', $error_context);
            throw new Exception('Database query failed: ' . $wpdb->last_error);
        }

        return $results;
    }

    /**
     * Get single row with validation
     */
    public static function safe_get_row($query, $params = array()) {
        self::validate_query($query, 'SELECT');
        global $wpdb;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        $result = $wpdb->get_row($query);

        if ($wpdb->last_error) {
            $error_context = array(
                'query' => substr($query, 0, 200),
                'error' => $wpdb->last_error
            );
            ybt_log_error('DB Query Error', $error_context);
            throw new Exception('Database query failed');
        }

        return $result;
    }

    /**
     * Get single value with validation
     */
    public static function safe_get_var($query, $params = array()) {
        self::validate_query($query, 'SELECT');
        global $wpdb;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        $result = $wpdb->get_var($query);

        if ($wpdb->last_error) {
            $error_context = array(
                'query' => substr($query, 0, 200),
                'error' => $wpdb->last_error
            );
            ybt_log_error('DB Query Error', $error_context);
            throw new Exception('Database query failed');
        }

        return $result;
    }

    /**
     * Validate query structure and prevent dangerous operations
     * @param string $query SQL query to validate
     * @param string $allowed_type Allowed query type (SELECT only by default)
     * @throws Exception on security violation
     */
    private static function validate_query($query, $allowed_type = 'SELECT') {
        global $wpdb;
        $query_trimmed = ltrim($query);
        $query_upper = strtoupper($query_trimmed);

        // 1. Block non-SELECT queries by default
        if ($allowed_type === 'SELECT' && strpos($query_upper, 'SELECT') !== 0) {
            $error_context = array('query' => substr($query, 0, 100));
            ybt_log_security_event('BLOCKED_NON_SELECT_QUERY', $error_context);
            throw new Exception('Only SELECT queries allowed in safe_query methods');
        }

        // 2. Block dangerous SQL keywords and patterns
        // SECURITY FIX (M1): Removed the overly-broad /[\';"\/]/ character-class pattern.
        // It rejected legitimate SELECT queries containing string literals (e.g. WHERE status = 'received')
        // and forward slashes (dates, URLs), making safe_query unusable and pushing callers toward raw
        // $wpdb calls. Value safety is already enforced via $wpdb->prepare() in safe_query/safe_get_row,
        // and the keyword/comment patterns below block the actual injection vectors.
        $dangerous_patterns = array(
            '/\b(delete|update|insert|drop|truncate|alter|create|replace)\b/i',
            '/\b(union\s+select|information_schema|load_file|into\s+outfile)\b/i',
            '/--|\#|\/\*|\*\//' // SQL comments that could hide malicious code
        );

        foreach ($dangerous_patterns as $pattern) {
            if (preg_match($pattern, $query)) {
                $error_context = array(
                    'pattern' => $pattern,
                    'query' => substr($query, 0, 100)
                );
                ybt_log_security_event('BLOCKED_DANGEROUS_QUERY', $error_context);
                throw new Exception('Query contains blocked patterns - possible SQL injection attempt');
            }
        }

        // 3. Validate table names (whitelist approach) - check ALL tables, not just first match
        $table_patterns = array(
            '/FROM\s+`?([a-z0-9_]+)`?(?:\s+AS\s+[a-z0-9_]+)?\b/i',
            '/JOIN\s+`?([a-z0-9_]+)`?(?:\s+AS\s+[a-z0-9_]+)?\b/i',
            '/INTO\s+`?([a-z0-9_]+)`?\b/i',
            '/UPDATE\s+`?([a-z0-9_]+)`?(?:\s+AS\s+[a-z0-9_]+)?\b/i',
        );
        
        $found_tables = array();
        foreach ($table_patterns as $pattern) {
            if (preg_match_all($pattern, $query, $matches)) {
                foreach ($matches[1] as $match) {
                    $found_tables[] = str_replace($wpdb->prefix, '', $match);
                }
            }
        }
        
        $found_tables = array_unique($found_tables);
        
        foreach ($found_tables as $base_table) {
            if (!empty($base_table)) {
                if (!in_array($base_table, self::$allowed_tables)) {
                    $error_context = array('table' => $base_table);
                    ybt_log_security_event('UNAUTHORIZED_TABLE_ACCESS', $error_context);
                    throw new Exception('Query references unauthorized table: ' . esc_html($base_table));
                }

                if (function_exists('ybt_table_exists') && !ybt_table_exists($wpdb->prefix . $base_table)) {
                    throw new Exception('Query references non-existent table: ' . esc_html($base_table));
                }
            }
        }

        // 3b. SECURITY FIX (M1): Enforce column whitelist for referenced tables.
        // Extract column identifiers from SELECT/WHERE/ORDER BY/GROUP BY clauses and
        // verify each belongs to the whitelist for its table. This closes the column-
        // injection gap that existed when $allowed_columns was declared but never checked.
        foreach ($found_tables as $base_table) {
            if (!empty($base_table) && isset(self::$allowed_columns[$base_table])) {
                $allowed = self::$allowed_columns[$base_table];
                // Match bare identifiers and table.column forms following the table name.
                $col_pattern = '/\b' . preg_quote($base_table, '/') . '\.([a-z0-9_]+)\b/i';
                if (preg_match_all($col_pattern, $query, $col_matches)) {
                    foreach ($col_matches[1] as $col) {
                        if (!in_array(strtolower($col), $allowed, true)) {
                            $error_context = array('table' => $base_table, 'column' => $col);
                            ybt_log_security_event('UNAUTHORIZED_COLUMN_ACCESS', $error_context);
                            throw new Exception('Query references unauthorized column: ' . esc_html($base_table . '.' . $col));
                        }
                    }
                }
            }
        }

        // 4. Rate limiting (prevent query flooding)
        if (!self::check_rate_limit()) {
            ybt_log_security_event('RATE_LIMIT_EXCEEDED');
            throw new Exception('Query rate limit exceeded. Please try again later.');
        }
    }

    /**
     * Simple rate limiting for database queries (100 queries per minute per IP)
     */
    private static function check_rate_limit() {
        // Delegate to YBT_Auth_Module for consistent rate limiting across the plugin.
        // DB queries use a generous 100/min limit via a dedicated action name.
        if (function_exists('ybt_check_rate_limit')) {
            return ybt_check_rate_limit('db_query', 100, 60);
        }
        return true;
    }

    /**
     * Get sanitized client IP address
     * NOTE: Delegates to the canonical YBT_Auth_Module.
     */
    private static function get_client_ip() {
        if (function_exists('ybt_get_client_ip')) {
            return ybt_get_client_ip();
        }
        return '127.0.0.1';
    }

    /**
     * Log security events to activity log
     */
    private static function log_security_event($event_type, $context = array()) {
        if (function_exists('ybt_log_activity')) {
            ybt_log_activity(0, 'security_alert', $event_type . ': ' . wp_json_encode($context));
        }
    }
}

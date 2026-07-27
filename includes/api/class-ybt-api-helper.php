<?php
/**
 * YBT API Helper Methods
 */

if (!defined('ABSPATH')) exit;

class YBT_API_Helper {

    /**
     * Generate JWT token for mobile authentication
     */
    public static function generate_token($user_id, $expiry_days = 7) {
        $issued_at = time();
        $expiration = $issued_at + ($expiry_days * 86400);

        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $payload = [
            'user_id' => $user_id,
            'iat' => $issued_at,
            'exp' => $expiration
        ];

        $secret_key = self::get_secret_key();
        if (!$secret_key) {
            // Cannot sign without a key — caller must handle false.
            return false;
        }

        $base64_header = self::base64url_encode(json_encode($header));
        $base64_payload = self::base64url_encode(json_encode($payload));

        $signature = hash_hmac('sha256', $base64_header . "." . $base64_payload, $secret_key, true);
        $base64_signature = self::base64url_encode($signature);

        return $base64_header . '.' . $base64_payload . '.' . $base64_signature;
    }

    /**
     * Validate and decode JWT token from the current request.
     *
     * @return array|false Payload on success, false on failure
     */
    public static function validate_token() {
        // Delegate to the canonical shared token extractor
        $token = function_exists('ybt_get_request_token') ? ybt_get_request_token() : '';
        return self::validate_token_string($token);
    }

    /**
     * Validate a raw token string and return payload.
     *
     * DRY: Single canonical implementation shared by validate_token() and
     * any caller that already holds a token string.
     *
     * @param string $token Raw JWT string.
     * @return array|false Payload on success, false on failure.
     */
    public static function validate_token_string($token) {
        if (empty($token)) {
            return false;
        }

        $token_parts = explode('.', $token);
        if (count($token_parts) !== 3) {
            return false;
        }

        list($base64_header, $base64_payload, $base64_signature) = $token_parts;

        $secret_key = self::get_secret_key();
        if (!$secret_key) {
            return false;
        }

        $signature = self::base64url_decode($base64_signature);
        $expected_signature = hash_hmac('sha256', $base64_header . "." . $base64_payload, $secret_key, true);

        if (!hash_equals($signature, $expected_signature)) {
            return false;
        }

        $payload = json_decode(self::base64url_decode($base64_payload), true);
        if (!$payload) {
            return false;
        }

        // Check expiration
        if (isset($payload['exp']) && time() > $payload['exp']) {
            return false;
        }

        return $payload;
    }

    /**
     * Base64URL Encode (Standard for JWT)
     */
    public static function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64URL Decode
     */
    public static function base64url_decode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Get secret key for JWT (Harmonized with main plugin)
     *
     * SECURITY FIX (AUDIT-C3): Removed the auto-generate-and-store fallback that
     * silently created a key in wp_options whenever the helper was called without
     * a configured secret. This bypassed the main plugin's hard-fail in
     * ybt_get_jwt_secret_key() and could lead to:
     *   - Silent key regeneration on every cache flush
     *   - Invalidated JWT tokens
     *   - Keys stored in a backup-leakable options table
     *
     * Now delegates entirely to ybt_get_jwt_secret_key() which properly fails
     * hard (returns false, logs critical) if no key is configured. Callers must
     * handle the false return.
     */
    private static function get_secret_key() {
        // Delegate to the canonical implementation which has proper fallback chain:
        // Environment var -> defined constant -> AUTH_KEY -> stored option -> FAIL HARD
        if (function_exists('ybt_get_jwt_secret_key')) {
            $key = ybt_get_jwt_secret_key();
            if (!empty($key) && is_string($key)) {
                return $key;
            }
        }

        // Last resort: use AUTH_KEY if available (consistent with ajax-helpers.php behavior)
        if (defined('AUTH_KEY') && AUTH_KEY !== 'put your unique phrase here') {
            return AUTH_KEY;
        }

        // Fail hard — no silent generation
        if (function_exists('ybt_log_error')) {
            ybt_log_error('JWT secret not configured. Mobile API will fail. Define YBT_JWT_SECRET_KEY or set env var.', array(
                'context' => 'YBT_API_Helper::get_secret_key',
                'level' => 'critical'
            ));
        }
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[YBT] JWT secret missing. Generate one in admin or define YBT_JWT_SECRET_KEY.');
        }
        if (function_exists('ybt_log_security_event')) {
            ybt_log_security_event('JWT_SECRET_MISSING', array(
                'context' => 'YBT_API_Helper::get_secret_key'
            ));
        }
        return false;
    }

    /**
     * Sanitize and validate input
     * SECURITY FIXED: Use explicit $_POST/$_GET instead of $_REQUEST
     */
    public static function get_input($key, $default = '', $type = 'text', $method = 'post') {
        // SECURITY: Use explicit request method instead of combined $_REQUEST
        if ($method === 'get') {
            $value = isset($_GET[$key]) ? wp_unslash($_GET[$key]) : $default;
        } else {
            $value = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : $default;
        }

        if (function_exists('ybt_auth')) {
            return ybt_auth()->sanitize_input($value, $type);
        }

        // Fallback sanitization
        switch ($type) {
            case 'int': return intval($value);
            case 'float': return floatval($value);
            case 'email': return sanitize_email($value);
            case 'textarea': return sanitize_textarea_field($value);
            case 'url': return esc_url_raw($value);
            default: return sanitize_text_field($value);
        }
    }

    /**
     * Log message with structure
     */
    public static function log($message, $level = 'info', $context = array()) {
        if (function_exists('ybt_logger')) {
            switch (strtolower($level)) {
                case 'critical': ybt_logger()->critical($message, $context); break;
                case 'error':    ybt_logger()->error($message, $context); break;
                case 'warning':  ybt_logger()->warning($message, $context); break;
                case 'debug':    ybt_logger()->debug($message, $context); break;
                default:         ybt_logger()->info($message, $context); break;
            }
            return;
        }

        error_log(sprintf('[YBT-API][%s] %s %s', strtoupper($level), $message, !empty($context) ? json_encode($context) : ''));
    }
}

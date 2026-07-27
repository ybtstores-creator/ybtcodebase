<?php
/**
 * YBT Auth Core — JWT, API Key, and CSRF token management.
 *
 * Extracted from YBT_Auth_Module (v3.6 refactor) to provide a focused
 * module for authentication-token concerns only.
 *
 * Owns:
 *   - JWT generation / validation / secret resolution
 *   - API key verification and sanitization
 *   - CSRF protection (WP-Nonce for admin, HMAC for stateless mobile)
 *   - Bearer-token extraction from requests
 *
 * @since   3.6
 * @package YBT_Packer
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class YBT_Auth_Core {

    /* ─── Singleton ────────────────────────────────────────────────── */

    private static ?self $instance = null;

    public static function get_instance(): self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->jwt_secret = $this->resolve_jwt_secret();
    }

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize a singleton.' );
    }

    /* ─── JWT Secret ───────────────────────────────────────────────── */

    /** @var string|false Resolved JWT secret (false = not configured). */
    private $jwt_secret = false;

    /**
     * Resolve the JWT secret key from environment, constant, or wp_options.
     *
     * @return string|false  The secret, or false when not configured.
     */
    private function resolve_jwt_secret() {
        // 1. Environment variable (most secure)
        if ( getenv( 'YBT_JWT_SECRET_KEY' ) ) {
            return getenv( 'YBT_JWT_SECRET_KEY' );
        }
        // 2. PHP constant
        if ( defined( 'YBT_JWT_SECRET_KEY' ) ) {
            return YBT_JWT_SECRET_KEY;
        }
        // 3. WordPress AUTH_KEY fallback
        if ( defined( 'AUTH_KEY' ) ) {
            return AUTH_KEY;
        }
        // 4. Persisted option (seeded once by the activator)
        $stored = get_option( 'ybt_jwt_secret_key' );
        if ( $stored ) {
            return $stored;
        }

        // No key available — fail loudly for the admin, silently for the request.
        if ( function_exists( 'ybt_log_security_event' ) ) {
            ybt_log_security_event( 'JWT_SECRET_MISSING', [
                'message' => 'No JWT secret key configured. Define YBT_JWT_SECRET_KEY or set the env var.',
                'file'    => 'class-ybt-auth-core.php',
                'line'    => __LINE__,
            ] );
        }
        return false;
    }

    /**
     * Return the JWT secret key (public accessor).
     *
     * @return string|false
     */
    public function get_jwt_secret() {
        return $this->jwt_secret;
    }

    /* ─── Base64URL ────────────────────────────────────────────────── */

    /** Base-64 URL-encode (RFC 7515 §2). */
    public function base64url_encode( string $data ): string {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    /** Base-64 URL-decode (RFC 7515 §2). */
    public function base64url_decode( string $data ): string {
        $remainder = strlen( $data ) % 4;
        if ( $remainder ) {
            $data .= str_repeat( '=', 4 - $remainder );
        }
        return base64_decode( strtr( $data, '-_', '+/' ) );
    }

    /* ─── JWT Generation / Validation ──────────────────────────────── */

    /**
     * Generate a signed JWT for a user.
     *
     * @param int $user_id      WordPress user ID.
     * @param int $expiry_days   Token lifetime in days (default 7).
     * @return string|false      Compact JWT string, or false on failure.
     */
    public function generate_jwt( int $user_id, int $expiry_days = 7 ) {
        $secret = $this->jwt_secret;
        if ( empty( $secret ) || ! is_string( $secret ) ) {
            if ( function_exists( 'ybt_log_security_event' ) ) {
                ybt_log_security_event( 'JWT_GENERATION_FAILED', [
                    'reason' => 'no_secret_key',
                    'file'   => 'class-ybt-auth-core.php',
                    'line'   => __LINE__,
                ] );
            }
            return false;
        }

        $header  = $this->base64url_encode( json_encode( [ 'typ' => 'JWT', 'alg' => 'HS256' ] ) );
        $payload = $this->base64url_encode( json_encode( [
            'user_id' => $user_id,
            'iat'     => time(),
            'exp'     => time() + ( $expiry_days * DAY_IN_SECONDS ),
        ] ) );

        $signature = $this->base64url_encode(
            hash_hmac( 'sha256', "$header.$payload", $secret, true )
        );

        return "$header.$payload.$signature";
    }

    /**
     * Validate a JWT string and return its decoded payload.
     *
     * @param string $token  The compact JWT string.
     * @return array|false   Decoded payload array, or false on failure.
     */
    public function validate_jwt( string $token ) {
        if ( empty( $token ) ) {
            return false;
        }

        $parts = explode( '.', $token );
        if ( count( $parts ) !== 3 ) {
            return false;
        }

        [ $header, $payload, $signature ] = $parts;

        $secret = $this->jwt_secret;
        if ( empty( $secret ) || ! is_string( $secret ) ) {
            if ( function_exists( 'ybt_log_security_event' ) ) {
                ybt_log_security_event( 'JWT_VALIDATION_FAILED', [
                    'reason' => 'no_secret_key',
                    'file'   => 'class-ybt-auth-core.php',
                    'line'   => __LINE__,
                ] );
            }
            return false;
        }

        $expected = $this->base64url_encode(
            hash_hmac( 'sha256', "$header.$payload", $secret, true )
        );

        if ( ! hash_equals( $expected, $signature ) ) {
            return false;
        }

        $data = json_decode( $this->base64url_decode( $payload ), true );

        if ( ! is_array( $data ) ) {
            return false;
        }

        if ( isset( $data['exp'] ) && time() > (int) $data['exp'] ) {
            return false;
        }

        return $data;
    }

    /* ─── Bearer Token Extraction ──────────────────────────────────── */

    /**
     * Extract a bearer token from the current HTTP request.
     *
     * Checks POST body (backwards-compat) and Authorization header.
     * GET-parameter tokens are intentionally NOT supported (Referer leakage).
     *
     * @return string  The token, or empty string.
     */
    public function get_request_token(): string {
        $token = '';

        // 1. POST body (mobile backwards-compat)
        if ( ! empty( $_POST['token'] ) ) {
            $token = sanitize_text_field( wp_unslash( $_POST['token'] ) );
        }

        // 2. Authorization header
        if ( empty( $token ) ) {
            $auth_header = '';
            if ( isset( $_SERVER['Authorization'] ) ) {
                $auth_header = $_SERVER['Authorization'];
            } elseif ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
                $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
            } elseif ( isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
                // Apache often strips the header; mod_rewrite re-injects it here.
                $auth_header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            } elseif ( function_exists( 'getallheaders' ) ) {
                $headers = getallheaders();
                $auth_header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
            }

            if ( ! empty( $auth_header ) && preg_match( '/Bearer\s+(.*)$/i', $auth_header, $m ) ) {
                $token = sanitize_text_field( trim( $m[1] ) );
            }
        }

        return $token;
    }

    /* ─── API Key Verification ─────────────────────────────────────── */

    /**
     * Verify a plain-text API key against its stored bcrypt/SHA-256 hash.
     *
     * @param string      $api_key      Plain-text key from the request.
     * @param string|null $stored_hash  Stored hash; defaults to `ybt_api_key_hash` option.
     * @return bool
     */
    public function verify_api_key( string $api_key, ?string $stored_hash = null ): bool {
        if ( empty( $api_key ) || ! is_string( $api_key ) ) {
            return false;
        }

        if ( $stored_hash === null ) {
            $stored_hash = get_option( 'ybt_api_key_hash' );
        }

        if ( empty( $stored_hash ) || ! is_string( $stored_hash ) ) {
            return false;
        }

        // Preferred: bcrypt / phpass
        if ( function_exists( 'ybt_encryption' ) ) {
            if ( ybt_encryption()->verify_api_key( $api_key, $stored_hash ) ) {
                return true;
            }
        } elseif ( function_exists( 'wp_check_password' ) && wp_check_password( $api_key, $stored_hash ) ) {
            return true;
        }

        // Legacy: raw SHA-256 hex (64 chars) from older versions
        if ( preg_match( '/^[a-f0-9]{64}$/i', $stored_hash ) ) {
            return hash_equals( strtolower( $stored_hash ), hash( 'sha256', $api_key ) );
        }

        return false;
    }

    /**
     * Sanitize an API key string.
     *
     * @param string $api_key
     * @return string  Sanitized key, or empty string when invalid.
     */
    public function sanitize_api_key( string $api_key ): string {
        $key = trim( sanitize_text_field( $api_key ) );
        if ( ! preg_match( '/^[a-zA-Z0-9_-]{16,}$/', $key ) ) {
            return '';
        }
        return $key;
    }

    /* ─── CSRF: WP-Nonce (admin / logged-in) ──────────────────────── */

    /**
     * Generate a CSRF token pair for a form (admin / logged-in context).
     *
     * @param string $form_id  Logical form identifier.
     * @return array{token: string, form_id: string, expires: int}
     */
    public function generate_csrf_token( string $form_id ): array {
        $token     = wp_create_nonce( 'ybt_csrf_' . $form_id );
        $transient = 'ybt_csrf_token_' . wp_hash( $token );
        set_transient( $transient, $form_id, HOUR_IN_SECONDS );

        return [
            'token'   => $token,
            'form_id' => $form_id,
            'expires' => time() + HOUR_IN_SECONDS,
        ];
    }

    /**
     * Validate a CSRF token + form-id pair (single-use; consumed on success).
     *
     * @param string $token
     * @param string $form_id
     * @return bool
     */
    public function validate_csrf_token( string $token, string $form_id ): bool {
        if ( empty( $token ) || empty( $form_id ) ) {
            return false;
        }

        $transient      = 'ybt_csrf_token_' . wp_hash( $token );
        $stored_form_id = get_transient( $transient );

        if ( $stored_form_id === false || $stored_form_id !== $form_id ) {
            if ( function_exists( 'ybt_log_security_event' ) ) {
                ybt_log_security_event( 'csrf_validation_failed', [
                    'form_id' => $form_id,
                    'ip'      => $this->get_client_ip(),
                ] );
            }
            return false;
        }

        // Consume the token
        delete_transient( $transient );

        return wp_verify_nonce( $token, 'ybt_csrf_' . $form_id );
    }

    /**
     * Thin wrapper around wp_verify_nonce that also logs failures.
     *
     * @param string $nonce
     * @param string $action  Nonce action string.
     * @return bool
     */
    public function verify_nonce( string $nonce, string $action = 'ybt_nonce' ): bool {
        if ( wp_verify_nonce( $nonce, $action ) ) {
            return true;
        }

        if ( function_exists( 'ybt_log_security_event' ) ) {
            ybt_log_security_event( 'nonce_verification_failed', [
                'action' => $action,
                'ip'     => $this->get_client_ip(),
            ] );
        }
        return false;
    }

    /* ─── CSRF: HMAC (stateless mobile) ────────────────────────────── */

    /**
     * Generate an IP+UA-bound CSRF token for mobile auth endpoints.
     *
     * Token is valid for 5 minutes.  Mobile clients must fetch this via
     * GET /wp-json/ybt/v1/auth/csrf-token before calling login/register.
     *
     * @return string  Base64-encoded token.
     */
    public function generate_mobile_csrf_token(): string {
        $ip      = $this->get_client_ip();
        $ua_fp   = $this->get_ua_fingerprint();
        $secret  = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
        $ts      = time();
        $payload = "$ts|$ip|$ua_fp";
        $mac     = hash_hmac( 'sha256', $payload, $secret );

        return base64_encode( "$ts:$mac" );
    }

    /**
     * Validate an IP+UA-bound CSRF token for mobile auth endpoints.
     *
     * @param string $token
     * @return bool
     */
    public function validate_mobile_csrf_token( string $token ): bool {
        if ( empty( $token ) ) {
            return false;
        }

        $decoded = base64_decode( $token, true );
        if ( $decoded === false ) {
            return false;
        }

        $parts = explode( ':', $decoded, 2 );
        if ( count( $parts ) !== 2 ) {
            return false;
        }

        [ $ts_b64, $provided_mac ] = $parts;
        $timestamp = (int) $ts_b64;

        // Must be within 5 minutes
        if ( abs( time() - $timestamp ) > 300 ) {
            return false;
        }

        $ip       = $this->get_client_ip();
        $ua_fp    = $this->get_ua_fingerprint();
        $secret   = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
        $payload  = "$timestamp|$ip|$ua_fp";
        $expected = hash_hmac( 'sha256', $payload, $secret );

        return hash_equals( $expected, $provided_mac );
    }

    /**
     * Return a 16-char SHA-256 fingerprint of the current User-Agent string.
     *
     * @return string
     */
    private function get_ua_fingerprint(): string {
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] )
            ? sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] )
            : '';
        return substr( hash( 'sha256', $ua ), 0, 16 );
    }

    /* ─── Cross-module helper ──────────────────────────────────────── */

    /**
     * Delegate IP detection to YBT_Security_Module (owns this concern).
     *
     * @return string
     */
    private function get_client_ip(): string {
        return YBT_Security_Module::get_instance()->get_client_ip();
    }
}
<?php
/**
 * YBT Auth Module — Backward-Compatibility Facade
 *
 * As of v3.6 the monolithic YBT_Auth_Module has been split into three
 * focused, single-responsibility modules:
 *
 *   - YBT_Auth_Core        JWT, API keys, CSRF tokens, bearer extraction
 *   - YBT_Security_Module  IP detection, rate limiting, login tracking,
 *                          IP blocking, security logging, WP hardening
 *   - YBT_Input_Guard      File validation, input sanitization, password strength
 *
 * This class preserves the original YBT_Auth_Module API by delegating
 * every call to the appropriate module.  Existing callers — including
 * the ybt_auth() accessor and all ybt_*() global wrappers — continue
 * to work without modification.
 *
 * New code should depend on the focused modules directly.
 *
 * @version 3.6
 * @package YBT_Packer
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class YBT_Auth_Module {

    /* ─── Singleton ────────────────────────────────────────────────── */

    private static ?self $instance = null;

    /** @var YBT_Auth_Core */
    private YBT_Auth_Core $core;

    /** @var YBT_Security_Module */
    private YBT_Security_Module $security;

    /** @var YBT_Input_Guard */
    private YBT_Input_Guard $input;

    public static function get_instance(): self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Instantiate the three focused modules.
        // YBT_Security_Module registers WordPress hooks in its constructor.
        $this->core     = YBT_Auth_Core::get_instance();
        $this->security = YBT_Security_Module::get_instance();
        $this->input    = YBT_Input_Guard::get_instance();
    }

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize a singleton.' );
    }

    /* ─── Sub-module accessors (for new code) ──────────────────────── */

    public function core():     YBT_Auth_Core        { return $this->core; }
    public function security(): YBT_Security_Module  { return $this->security; }
    public function input():    YBT_Input_Guard      { return $this->input; }

    /* ════════════════════════════════════════════════════════════════
     *  DELEGATION: YBT_Auth_Core (JWT, API Key, CSRF)
     * ════════════════════════════════════════════════════════════════ */

    public function get_jwt_secret() {
        return $this->core->get_jwt_secret();
    }

    public function base64url_encode( string $data ): string {
        return $this->core->base64url_encode( $data );
    }

    public function base64url_decode( string $data ): string {
        return $this->core->base64url_decode( $data );
    }

    public function generate_jwt( int $user_id, int $expiry_days = 7 ) {
        return $this->core->generate_jwt( $user_id, $expiry_days );
    }

    public function validate_jwt( string $token ) {
        return $this->core->validate_jwt( $token );
    }

    public function get_request_token(): string {
        return $this->core->get_request_token();
    }

    public function verify_api_key( string $api_key, ?string $stored_hash = null ): bool {
        return $this->core->verify_api_key( $api_key, $stored_hash );
    }

    public function sanitize_api_key( string $api_key ): string {
        return $this->core->sanitize_api_key( $api_key );
    }

    public function generate_csrf_token( string $form_id ): array {
        return $this->core->generate_csrf_token( $form_id );
    }

    public function validate_csrf_token( string $token, string $form_id ): bool {
        return $this->core->validate_csrf_token( $token, $form_id );
    }

    public function verify_nonce( string $nonce, string $action = 'ybt_nonce' ): bool {
        return $this->core->verify_nonce( $nonce, $action );
    }

    public function generate_mobile_csrf_token(): string {
        return $this->core->generate_mobile_csrf_token();
    }

    public function validate_mobile_csrf_token( string $token ): bool {
        return $this->core->validate_mobile_csrf_token( $token );
    }

    /* ════════════════════════════════════════════════════════════════
     *  DELEGATION: YBT_Security_Module (IP, Rate Limit, Login, Blocking)
     * ════════════════════════════════════════════════════════════════ */

    public function get_client_ip(): string {
        return $this->security->get_client_ip();
    }

    public function check_rate_limit( string $action = 'general', int $max_attempts = 5, int $window_seconds = 300 ): bool {
        return $this->security->check_rate_limit( $action, $max_attempts, $window_seconds );
    }

    public function clear_rate_limit( string $action = 'general' ): void {
        $this->security->clear_rate_limit( $action );
    }

    public function get_rate_limit_status( string $action = 'general', int $max_attempts = 5, int $window_seconds = 300 ): array {
        return $this->security->get_rate_limit_status( $action, $max_attempts, $window_seconds );
    }

    public function track_login_failed( string $username ): void {
        $this->security->track_login_failed( $username );
    }

    public function track_login_success( string $user_login, $user ): void {
        $this->security->track_login_success( $user_login, $user );
    }

    public function check_login( $user, string $username, string $password ) {
        return $this->security->check_login( $user, $username, $password );
    }

    public function block_ip( string $ip, ?int $duration = null, string $reason = '' ): void {
        $this->security->block_ip( $ip, $duration, $reason );
    }

    public function is_ip_blocked( ?string $ip = null ): bool {
        return $this->security->is_ip_blocked( $ip );
    }

    public function get_security_stats(): array {
        return $this->security->get_security_stats();
    }

    public function log_security_event( string $event_type, array $details = [] ): void {
        $this->security->log_security_event( $event_type, $details );
    }

    public function get_event_severity( string $event_type ): string {
        return $this->security->get_event_severity( $event_type );
    }

    public function send_security_alert( object $event ): void {
        $this->security->send_security_alert( $event );
    }

    public function remove_version_from_urls( string $url ): string {
        return $this->security->remove_version_from_urls( $url );
    }

    public function control_heartbeat( array $settings ): array {
        return $this->security->control_heartbeat( $settings );
    }

    public function rest_security_check( $result ): mixed {
        return $this->security->rest_security_check( $result );
    }

    /* ════════════════════════════════════════════════════════════════
     *  DELEGATION: YBT_Input_Guard (Files, Sanitization, Passwords)
     * ════════════════════════════════════════════════════════════════ */

    public function validate_upload( array $file, array $allowed_types = [] ): array|\WP_Error {
        return $this->input->validate_upload( $file, $allowed_types );
    }

    public function is_malicious_filename( string $filename ): bool {
        return $this->input->is_malicious_filename( $filename );
    }

    public function sanitize_input( mixed $data, string $type = 'text' ): mixed {
        return $this->input->sanitize_input( $data, $type );
    }

    public function validate_password_strength( string $password, int $min_length = 8 ): array|true {
        return $this->input->validate_password_strength( $password, $min_length );
    }

    /* ════════════════════════════════════════════════════════════════
     *  SECURITY CONSTANTS (preserved for backward compatibility)
     * ════════════════════════════════════════════════════════════════ */

    const MAX_LOGIN_ATTEMPTS      = 5;
    const LOCKOUT_DURATION        = 900;
    const RATE_LIMIT_WINDOW       = 300;
    const MAX_REQUESTS_PER_WINDOW = 100;
}

/* ─── Convenience singleton accessor ────────────────────────────────── */

if ( ! function_exists( 'ybt_auth' ) ) {
    /**
     * Get the global YBT_Auth_Module instance.
     *
     * @return YBT_Auth_Module
     */
    function ybt_auth(): YBT_Auth_Module {
        return YBT_Auth_Module::get_instance();
    }
}

/* ─── Procedural wrappers (backward compatibility) ───────────────────
 *
 * Every public method on YBT_Auth_Module gets a thin global function
 * so legacy callers can use ybt_get_client_ip() etc.
 *
 * Over time, callers should migrate to ybt_auth()->method() or the
 * focused module: YBT_Security_Module::get_instance()->method().
 */

if ( ! function_exists( 'ybt_get_client_ip' ) ) {
    function ybt_get_client_ip(): string {
        return ybt_auth()->get_client_ip();
    }
}

if ( ! function_exists( 'ybt_clear_rate_limit' ) ) {
    function ybt_clear_rate_limit( string $action = 'general' ): void {
        ybt_auth()->clear_rate_limit( $action );
    }
}

if ( ! function_exists( 'ybt_get_jwt_secret' ) ) {
    function ybt_get_jwt_secret() {
        return ybt_auth()->get_jwt_secret();
    }
}

if ( ! function_exists( 'ybt_base64url_encode' ) ) {
    function ybt_base64url_encode( string $data ): string {
        return ybt_auth()->base64url_encode( $data );
    }
}

if ( ! function_exists( 'ybt_base64url_decode' ) ) {
    function ybt_base64url_decode( string $data ): string {
        return ybt_auth()->base64url_decode( $data );
    }
}

if ( ! function_exists( 'ybt_generate_jwt' ) ) {
    function ybt_generate_jwt( int $user_id, int $expiry_days = 7 ) {
        return ybt_auth()->generate_jwt( $user_id, $expiry_days );
    }
}

if ( ! function_exists( 'ybt_validate_jwt' ) ) {
    function ybt_validate_jwt( ?string $token = null ) {
        $token = $token ?? ybt_auth()->get_request_token();
        return ybt_auth()->validate_jwt( $token );
    }
}

if ( ! function_exists( 'ybt_get_request_token' ) ) {
    function ybt_get_request_token(): string {
        return ybt_auth()->get_request_token();
    }
}

if ( ! function_exists( 'ybt_verify_api_key' ) ) {
    function ybt_verify_api_key( string $api_key, ?string $stored_hash = null ): bool {
        return ybt_auth()->verify_api_key( $api_key, $stored_hash );
    }
}

if ( ! function_exists( 'ybt_generate_csrf_token' ) ) {
    function ybt_generate_csrf_token( string $form_id ): array {
        return ybt_auth()->generate_csrf_token( $form_id );
    }
}

if ( ! function_exists( 'ybt_validate_csrf_token' ) ) {
    function ybt_validate_csrf_token( string $token, string $form_id ): bool {
        return ybt_auth()->validate_csrf_token( $token, $form_id );
    }
}

if ( ! function_exists( 'ybt_verify_nonce' ) ) {
    function ybt_verify_nonce( string $nonce, string $action = 'ybt_nonce' ): bool {
        return ybt_auth()->verify_nonce( $nonce, $action );
    }
}
<?php
/**
 * YBT Input Guard — Input sanitization and password strength checking.
 *
 * File validation (validate_upload, is_malicious_filename) has been
 * consolidated into YBT_File_Validator as the single source of truth.
 *
 * This module now owns:
 *   - Context-aware input sanitization
 *   - Password strength validation
 *
 * @since   3.6  Extracted from YBT_Auth_Module.
 * @since   3.7  File validation delegated to YBT_File_Validator.
 * @package YBT_Packer
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class YBT_Input_Guard {

    /* ─── Singleton ────────────────────────────────────────────────── */

    private static ?self $instance = null;

    public static function get_instance(): self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize a singleton.' );
    }

    /* ─── File Validation (delegated to YBT_File_Validator) ────────── */

    /**
     * Validate an uploaded file for security.
     *
     * Delegates entirely to YBT_File_Validator — the single source of
     * truth for all file validation.  Kept for backward compatibility.
     *
     * @param array $file          A single entry from $_FILES.
     * @param array $allowed_types Allowed extensions (empty = default set).
     * @return array|\WP_Error  Validated file array, or WP_Error on failure.
     */
    public function validate_upload( array $file, array $allowed_types = [] ): array|\WP_Error {
        if ( ! class_exists( 'YBT_File_Validator' ) ) {
            if ( empty( $file ) || empty( $file['tmp_name'] ) || ! file_exists( $file['tmp_name'] ) ) {
                return new \WP_Error( 'no_file', 'No file uploaded.' );
            }
            return [ 'status' => 'ok', 'file' => $file ];
        }

        // Map extension arrays to MIME types for YBT_File_Validator
        $mime_map = [
            'jpg'  => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jpe'  => 'image/jpeg',
            'png'  => 'image/png',  'gif'  => 'image/gif',  'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
        ];

        $allowed_mimes = [];
        if ( ! empty( $allowed_types ) ) {
            foreach ( $allowed_types as $type ) {
                if ( isset( $mime_map[ strtolower( $type ) ] ) ) {
                    $allowed_mimes[] = $mime_map[ strtolower( $type ) ];
                } else {
                    $allowed_mimes[] = $type;
                }
            }
            $allowed_mimes = array_unique( $allowed_mimes );
        }

        return YBT_File_Validator::validate_upload( $file, $allowed_mimes );
    }

    /**
     * Check for malicious filename patterns.
     *
     * Delegates to YBT_File_Validator — kept for backward compatibility.
     *
     * @param string $filename
     * @return bool  True when the filename is suspicious.
     */
    public function is_malicious_filename( string $filename ): bool {
        if ( class_exists( 'YBT_File_Validator' ) ) {
            return YBT_File_Validator::is_malicious_filename( $filename );
        }
        $name = strtolower( basename( $filename ) );
        return (bool) preg_match( '/\.(php|phtml|exe|sh)$/i', $name ) || strpos( $name, '\x00' ) !== false;
    }

    /* ─── Input Sanitization ───────────────────────────────────────── */

    /**
     * Context-aware input sanitization.
     *
     * @param mixed  $data  Raw input.
     * @param string $type  Type hint: text|html|email|url|int|float|bool|array|json
     * @return mixed
     */
    public function sanitize_input( mixed $data, string $type = 'text' ): mixed {
        return match ( $type ) {
            'text'    => sanitize_text_field( (string) $data ),
            'html'    => wp_kses_post( (string) $data ),
            'email'   => sanitize_email( (string) $data ),
            'url'     => esc_url_raw( (string) $data ),
            'int'     => (int) $data,
            'float'   => (float) $data,
            'bool'    => (bool) $data,
            'array'   => array_map( 'sanitize_text_field', (array) $data ),
            'json'    => json_decode( (string) $data, true ) ?: [],
            default   => sanitize_text_field( (string) $data ),
        };
    }

    /* ─── Password Strength ────────────────────────────────────────── */

    /**
     * Validate password strength.
     *
     * @param string $password   The password to check.
     * @param int    $min_length Minimum length (default 8).
     * @return array|true  Associative array with `valid` + `message` on failure, true on success.
     */
    public function validate_password_strength( string $password, int $min_length = 8 ): array|true {
        if ( strlen( $password ) < $min_length ) {
            return [ 'valid' => false, 'message' => "Password must be at least $min_length characters." ];
        }
        if ( ! preg_match( '/[A-Z]/', $password ) ) {
            return [ 'valid' => false, 'message' => 'Password must contain at least one uppercase letter.' ];
        }
        if ( ! preg_match( '/[a-z]/', $password ) ) {
            return [ 'valid' => false, 'message' => 'Password must contain at least one lowercase letter.' ];
        }
        if ( ! preg_match( '/[0-9]/', $password ) ) {
            return [ 'valid' => false, 'message' => 'Password must contain at least one digit.' ];
        }
        return true;
    }
}
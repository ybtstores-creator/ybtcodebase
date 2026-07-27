<?php
/**
 * YBT Admin Settings AJAX Handlers
 *
 * @since 3.8 - All handlers migrated to YBT_Settings_Ajax (class-ybt-settings-ajax.php).
 * This file is kept as a stub for backward compatibility.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Maximum file upload size in bytes (5 MB) */
if ( ! defined( 'YBT_MAX_UPLOAD_SIZE' ) ) {
    define( 'YBT_MAX_UPLOAD_SIZE', 5 * 1024 * 1024 );
}

/**
 * Check if PHP discarded POST data because the request exceeded post_max_size.
 * Kept as global utility for backward compatibility.
 */
if ( ! function_exists( 'ybt_check_post_size_exceeded' ) ) {
    function ybt_check_post_size_exceeded() {
        if ( empty( $_POST ) && isset( $_SERVER['CONTENT_LENGTH'] ) && (int) $_SERVER['CONTENT_LENGTH'] > 0 ) {
            $max_size = ini_get( 'post_max_size' );
            wp_send_json_error(
                "Upload failed: The total request size exceeds the server's maximum ({$max_size}). " .
                'Please use a smaller image or provide a URL link instead.'
            );
        }
    }
}

/* See: includes/class-ybt-settings-ajax.php */

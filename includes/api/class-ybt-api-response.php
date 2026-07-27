<?php
/**
 * YBT API Response Standardizer
 *
 * Provides a consistent JSON response format for mobile API consumers.
 */

if (!defined('ABSPATH')) exit;

class YBT_API_Response {

    /**
     * Clear all output buffers for a clean JSON response.
     * DRY: previously duplicated in success() and error().
     */
    private static function clean_buffers() {
        while (ob_get_level()) {
            ob_end_clean();
        }
    }

    /**
     * Send a success response
     */
    public static function success($data = null, $message = 'Success') {
        self::clean_buffers();

        $response = array(
            'success' => true,
            'message' => $message,
            'timestamp' => current_time('mysql'),
        );

        if ($data !== null) {
            $response['data'] = $data;
        }

        wp_send_json($response);
    }

    /**
     * Send an error response
     */
    public static function error($message = 'An error occurred', $code = 'error', $status_code = 400, $details = null) {
        self::clean_buffers();

        $response = array(
            'success' => false,
            'message' => $message,
            'code'    => $code,
            'timestamp' => current_time('mysql'),
        );

        if ($details !== null) {
            $response['details'] = $details;
        }

        // Set HTTP status code
        status_header($status_code);

        wp_send_json($response);
    }

    /**
     * Send unauthorized response
     */
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, 'unauthorized', 401);
    }

    /**
     * Send forbidden response
     */
    public static function forbidden($message = 'Forbidden access') {
        self::error($message, 'forbidden', 403);
    }

    /**
     * Send validation error response
     */
    public static function validation_error($errors, $message = 'Validation failed') {
        self::error($message, 'validation_failed', 422, $errors);
    }
}

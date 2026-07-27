<?php
/**
 * YBT_Ajax_Handler — Base class for AJAX handler registration.
 *
 * Provides the common nonce → permission → business logic → response pattern.
 * Domain subclasses only implement the business logic method; the base class
 * handles repetitive boilerplate.
 *
 * Usage:
 *   class YBT_Tracking_Ajax extends YBT_Ajax_Handler { ... }
 *   YBT_Tracking_Ajax::register();
 *
 * @package YBT_Packer
 */
if (!defined('ABSPATH')) {
    exit;
}

abstract class YBT_Ajax_Handler {

    // =========================================================================
    // SUBCLASS HOOKS — Override these in your subclass
    // =========================================================================

    /**
     * Return an array of AJAX action names this handler serves.
     * Keys are WordPress AJAX action names, values are method names.
     *
     * Example:
     *   return [
     *       'ybt_my_action'     => 'handle_my_action',
     *       'ybt_my_other'      => 'handle_my_other',
     *   ];
     *
     * @return array<string, string>
     */
    abstract protected static function actions(): array;

    /**
     * Return the nonce action name used for verification.
     * Default: 'ybt_admin_nonce'.
     *
     * @return string
     */
    protected static function nonce_action(): string {
        return 'ybt_admin_nonce';
    }

    /**
     * Return the required capability, or empty string for logged-in users,
     * or 'public' for unauthenticated access.
     *
     * @return string
     */
    protected static function required_capability(): string {
        return 'manage_options';
    }

    // =========================================================================
    // REGISTRATION
    // =========================================================================

    /**
     * Register all AJAX actions declared by this handler.
     * Called once during bootstrap.
     */
    public static function register(): void {
        $handler_class = static::class;
        $instance = new $handler_class();
        foreach (static::actions() as $ajax_action => $method) {
            add_action("wp_ajax_{$ajax_action}", [$instance, $method]);
            if (static::required_capability() === 'public') {
                add_action("wp_ajax_nopriv_{$ajax_action}", [$instance, $method]);
            }
        }
    }

    /**
     * Auto-discover and register all YBT_Ajax_Handler subclasses.
     *
     * Scans the autoloader classmap for classes that extend YBT_Ajax_Handler
     * and calls ::register() on each. Replaces the manual foreach loop in
     * ybt-packer-service.php.
     *
     * @since 3.8
     */
    public static function register_all(): void {
        $autoloader = ybt_autoloader();
        $classmap   = $autoloader->get_classmap();

        foreach ( $classmap as $class_name => $file_path ) {
            // Only load classes that extend YBT_Ajax_Handler
            if ( ! is_subclass_of( $class_name, self::class ) ) {
                continue;
            }

            if ( method_exists( $class_name, 'register' ) ) {
                call_user_func( [ $class_name, 'register' ] );
            }
        }
    }

    // =========================================================================
    // BOILERPLATE HELPERS — Call these from subclass handle_* methods
    // =========================================================================

    /**
     * Verify the AJAX nonce. Sends JSON error and returns false on failure.
     *
     * @param string|null $action  Override nonce action (null = use static::nonce_action())
     * @return bool
     */
    protected function verify_nonce(?string $action = null): bool {
        $action = $action ?? static::nonce_action();
        $nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
        if (empty($nonce) || !wp_verify_nonce($nonce, $action)) {
            wp_send_json_error('Security check failed.');
            return false;
        }
        return true;
    }

    /**
     * Require admin capability. Sends JSON error and returns false on failure.
     *
     * @return bool
     */
    protected function require_admin(): bool {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized.');
            return false;
        }
        return true;
    }

    /**
     * Require user to be logged in. Sends JSON error and returns false on failure.
     *
     * @return bool
     */
    protected function require_login(): bool {
        if (!is_user_logged_in()) {
            wp_send_json_error('Login required.');
            return false;
        }
        return true;
    }

    /**
     * Check rate limit. Sends JSON error and returns false if exceeded.
     *
     * @param string $action_name   Rate limit action key.
     * @param int    $max_attempts  Max attempts in the window.
     * @param int    $window_seconds Time window in seconds.
     * @return bool
     */
    protected function check_rate_limit(string $action_name, int $max_attempts = 5, int $window_seconds = 300): bool {
        if (function_exists('ybt_check_rate_limit') && !ybt_check_rate_limit($action_name, $max_attempts, $window_seconds)) {
            wp_send_json_error('Rate limit exceeded. Please try again later.');
            return false;
        }
        return true;
    }

    /**
     * Clear output buffers for clean JSON responses (file uploads, etc.).
     */
    protected function clear_output_buffers(): void {
        if (function_exists('ybt_clear_output_buffers')) {
            ybt_clear_output_buffers();
        } else {
            while (ob_get_level()) {
                ob_end_clean();
            }
        }
    }

    /**
     * Get a sanitized POST parameter with a default value.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    protected function param(string $key, $default = '') {
        if (isset($_POST[$key])) {
            return is_array($_POST[$key]) ? array_map('sanitize_text_field', wp_unslash($_POST[$key])) : sanitize_text_field(wp_unslash($_POST[$key]));
        }
        return $default;
    }

    /**
     * Get an integer POST parameter.
     *
     * @param string $key
     * @param int    $default
     * @return int
     */
    protected function int_param(string $key, int $default = 0): int {
        return isset($_POST[$key]) ? intval($_POST[$key]) : $default;
    }

    /**
     * Get the current user ID (convenience).
     *
     * @return int
     */
    protected function user_id(): int {
        return get_current_user_id();
    }
}

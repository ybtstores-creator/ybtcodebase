<?php
/**
 * YBT_Chat_Ajax — AJAX handlers for the chat domain.
 *
 * Consolidates the 3 procedural chat AJAX handlers that were previously
 * in chat.php.  Follows the YBT_Ajax_Handler pattern for consistency.
 *
 * Handlers:
 *   - ybt_get_chat_users  → handle_get_chat_users
 *   - ybt_get_user_chat   → handle_get_user_chat
 *   - ybt_send_chat       → handle_send_chat
 *
 * @package YBT_Packer
 * @since   3.7
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Chat_Ajax extends YBT_Ajax_Handler {

    /** Maximum file upload size in bytes (5 MB) */
    private const MAX_UPLOAD_SIZE = 5 * 1024 * 1024;

    protected static function actions(): array {
        return [
            'ybt_get_chat_users' => 'handle_get_chat_users',
            'ybt_get_user_chat'  => 'handle_get_user_chat',
            'ybt_send_chat'      => 'handle_send_chat',
        ];
    }

    protected static function nonce_action(): string {
        return 'ybt_nonce';
    }

    protected static function required_capability(): string {
        return 'public'; // Chat is available to logged-in users
    }

    /**
     * Override register() to handle mixed capability levels:
     * - get_chat_users requires admin
     * - get_user_chat and send_chat require login
     */
    public static function register(): void {
        $handler_class = static::class;
        $instance = new $handler_class();

        // Admin-only: list all chat users
        add_action('wp_ajax_ybt_get_chat_users', [$instance, 'handle_get_chat_users']);

        // Logged-in users: get/send their own chat
        add_action('wp_ajax_ybt_get_user_chat', [$instance, 'handle_get_user_chat']);
        add_action('wp_ajax_ybt_send_chat', [$instance, 'handle_send_chat']);
    }

    // =========================================================================
    // HANDLERS
    // =========================================================================

    /**
     * Get list of users with chat messages (admin only).
     */
    public function handle_get_chat_users(): void {
        if (!$this->verify_nonce() || !$this->require_admin()) return;

        global $wpdb;

        $users = $wpdb->get_results(
            "SELECT DISTINCT
                u.ID as user_id,
                u.user_login as username,
                (SELECT COUNT(*) FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID AND is_read = 0 AND is_admin = 0) as unread_count,
                (SELECT MAX(date_created) FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID) as last_message
            FROM {$wpdb->users} u
            INNER JOIN {$wpdb->prefix}ybt_chat c ON u.ID = c.user_id
            ORDER BY last_message DESC"
        );

        wp_send_json_success($users);
    }

    /**
     * Get chat messages for a specific user.
     * Admins can view any user; regular users can only view their own.
     */
    public function handle_get_user_chat(): void {
        if (!$this->verify_nonce() || !$this->require_login()) return;

        global $wpdb;

        $current_user_id = $this->user_id();
        $target_user_id = $this->int_param('user_id', $current_user_id);

        // Non-admins can only view their own chat
        if (!current_user_can('manage_options') && $target_user_id !== $current_user_id) {
            wp_send_json_error('Unauthorized access');
            return;
        }

        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_chat WHERE user_id = %d ORDER BY date_created ASC",
            $target_user_id
        ));

        wp_send_json_success($messages);
    }

    /**
     * Send a chat message with optional file attachment.
     */
    public function handle_send_chat(): void {
        if (!$this->verify_nonce() || !$this->require_login()) return;

        // Check for oversized POST data
        $this->check_post_size_exceeded();

        global $wpdb;

        $current_user_id = $this->user_id();
        $is_admin = current_user_can('manage_options');
        $message = sanitize_textarea_field($_POST['message'] ?? '');
        $target_user_id = $this->int_param('target_user_id', $current_user_id);

        // Non-admins can only send to their own chat
        if (!$is_admin) {
            $target_user_id = $current_user_id;
        }

        $user_info = get_userdata($target_user_id);
        if (!$user_info) {
            wp_send_json_error('Invalid target user.');
            return;
        }

        // Handle file attachment
        $attachment_url = $this->handle_file_upload();

        if (empty($message) && empty($attachment_url)) {
            wp_send_json_error('Message or attachment is required.');
            return;
        }

        $result = $wpdb->insert($wpdb->prefix . 'ybt_chat', [
            'user_id'       => $target_user_id,
            'username'      => $user_info->user_login,
            'message'       => $message,
            'attachment'    => $attachment_url,
            'is_admin'      => $is_admin ? 1 : 0,
            'is_read'       => 0,
            'date_created'  => current_time('mysql'),
        ]);

        if ($result) {
            wp_send_json_success('Message sent');
        } else {
            wp_send_json_error('Failed to send message');
        }
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Check if POST data was discarded due to exceeding post_max_size.
     */
    private function check_post_size_exceeded(): void {
        if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
            $max_size = ini_get('post_max_size');
            wp_send_json_error(
                "Upload failed: The total request size exceeds the server's maximum ({$max_size}). " .
                'Please use a smaller file or send text instead.'
            );
        }
    }

    /**
     * Handle chat file upload with validation.
     *
     * @return string Attachment URL or empty string.
     */
    private function handle_file_upload(): string {
        if (empty($_FILES['chat_file']['name'])) {
            return '';
        }

        $file = $_FILES['chat_file'];

        // Check upload errors
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            wp_send_json_error('Attachment is too large. Maximum allowed size is 5 MB.');
            return '';
        }
        if ($file['size'] > self::MAX_UPLOAD_SIZE) {
            wp_send_json_error('Attachment is too large. Maximum allowed size is 5 MB.');
            return '';
        }

        // Validate file using centralized validator
        if (function_exists('ybt_validate_file_upload')) {
            $validation = ybt_validate_file_upload($file, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'], self::MAX_UPLOAD_SIZE);
            if (is_wp_error($validation)) {
                wp_send_json_error($validation->get_error_message());
                return '';
            }
            // Sanitize filename
            if (function_exists('ybt_sanitize_filename')) {
                $_FILES['chat_file']['name'] = ybt_sanitize_filename($file['name']);
            }
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload($_FILES['chat_file'], [
            'test_form' => false,
            'mimes'     => [
                'jpg|jpeg|jpe' => 'image/jpeg',
                'png'          => 'image/png',
                'gif'          => 'image/gif',
                'webp'         => 'image/webp',
                'pdf'          => 'application/pdf',
            ],
        ]);

        if (isset($upload['error'])) {
            wp_send_json_error('Upload failed: ' . $upload['error']);
            return '';
        }

        return $upload['url'] ?? '';
    }
}

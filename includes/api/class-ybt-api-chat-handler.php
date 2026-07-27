<?php
/**
 * YBT API Chat Handler
 */

if (!defined('ABSPATH')) exit;

class YBT_API_Chat_Handler extends YBT_API_Handler_Base {

    /**
     * Get chat messages — marks admin messages as read
     */
    public function get_messages() {
        $this->authenticate();

        global $wpdb;
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_chat WHERE user_id = %d ORDER BY date_created ASC",
            $this->user_id
        ));

        // Mark admin messages as read (read receipts)
        $wpdb->update(
            $wpdb->prefix . 'ybt_chat',
            array('is_read' => 1),
            array('user_id' => $this->user_id, 'is_admin' => 1, 'is_read' => 0)
        );

        YBT_API_Response::success(array('messages' => $messages));
    }

    /**
     * Send chat message — supports file attachments (user -> admin)
     */
    public function send_message() {
        $this->authenticate();

        $message = $this->get_param('message', '', 'textarea');

        // Handle file attachment (user -> admin)
        $attachment_url = '';
        if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            if (function_exists('ybt_validate_file_upload')) {
                $validation = ybt_validate_file_upload($_FILES['attachment'], array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'), 10485760);
                if (!is_wp_error($validation)) {
                    if (function_exists('ybt_sanitize_filename')) {
                        $_FILES['attachment']['name'] = ybt_sanitize_filename($_FILES['attachment']['name']);
                    }
                    if (!function_exists('wp_handle_upload')) require_once(ABSPATH . 'wp-admin/includes/file.php');
                    $upload = wp_handle_upload($_FILES['attachment'], array('test_form' => false));
                    if (!isset($upload['error'])) $attachment_url = $upload['url'];
                }
            }
        }

        if (empty($message) && empty($attachment_url)) YBT_API_Response::error('Message or attachment required', 'empty_message');

        global $wpdb;
        $user = get_userdata($this->user_id);

        $result = $wpdb->insert($wpdb->prefix . 'ybt_chat', array(
            'user_id' => $this->user_id,
            'username' => $user->user_login,
            'message' => $message,
            'attachment' => $attachment_url,
            'is_admin' => 0,
            'date_created' => current_time('mysql')
        ));

        if ($result) {
            YBT_API_Response::success(null, 'Message sent');
        } else {
            YBT_API_Response::error('Failed to send message', 'insert_failed');
        }
    }

    /**
     * Admin: Get all chat users — includes unread counts
     */
    public function admin_get_chats() {
        $this->require_admin();

        global $wpdb;
        $search = $this->get_param('search', '', 'text', 'get');
        $search_sql = "";
        if (!empty($search)) {
            $search_sql = $wpdb->prepare("AND (u.user_login LIKE %s OR u.display_name LIKE %s)", '%' . $wpdb->esc_like($search) . '%', '%' . $wpdb->esc_like($search) . '%');
        }

        $chat_users = $wpdb->get_results("
            SELECT DISTINCT
                u.ID as user_id,
                u.user_login as username,
                u.display_name,
                (SELECT COUNT(*) FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID AND is_read = 0 AND is_admin = 0) as unread_count,
                (SELECT message FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID ORDER BY date_created DESC LIMIT 1) as last_message,
                (SELECT date_created FROM {$wpdb->prefix}ybt_chat WHERE user_id = u.ID ORDER BY date_created DESC LIMIT 1) as last_message_date
            FROM {$wpdb->users} u
            JOIN {$wpdb->prefix}ybt_chat c ON u.ID = c.user_id
            WHERE 1=1 $search_sql
            ORDER BY last_message_date DESC
        ");

        foreach ($chat_users as &$user) {
            $user->custom_user_id = get_user_meta($user->user_id, 'ybt_custom_user_id', true) ?: 'Pending';
        }

        YBT_API_Response::success(array('chats' => $chat_users));
    }

    /**
     * Admin: Get specific user chat — marks user messages as read
     */
    public function admin_get_messages() {
        $this->require_admin();

        $target_user_id = $this->get_param('target_user_id', 0, 'int', 'get');
        if (!$target_user_id) YBT_API_Response::error('Target user ID required', 'missing_id');

        global $wpdb;
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_chat WHERE user_id = %d ORDER BY date_created ASC",
            $target_user_id
        ));

        // Mark messages from this user as read (read receipts)
        $wpdb->update(
            $wpdb->prefix . 'ybt_chat',
            array('is_read' => 1),
            array('user_id' => $target_user_id, 'is_admin' => 0, 'is_read' => 0)
        );

        YBT_API_Response::success(array('messages' => $messages));
    }

    /**
     * Admin: Send chat message — with file attachment + notification
     */
    public function admin_send_message() {
        $this->require_admin();

        $target_user_id = $this->get_param('target_user_id', 0, 'int');
        $message = $this->get_param('message', '', 'textarea');

        $attachment_url = '';
        if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            if (function_exists('ybt_auth')) {
                $upload = ybt_auth()->validate_upload($_FILES['attachment']);
                if ($upload['success']) $attachment_url = $upload['url'];
            } else {
                if (!function_exists('wp_handle_upload')) require_once(ABSPATH . 'wp-admin/includes/file.php');
                
                // SECURITY: Validate file before upload
                if (function_exists('ybt_validate_file_upload')) {
                    $validation = ybt_validate_file_upload($_FILES['attachment'], array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'), 10485760);
                    if (!is_wp_error($validation)) {
                        // Sanitize filename
                        if (function_exists('ybt_sanitize_filename')) {
                            $_FILES['attachment']['name'] = ybt_sanitize_filename($_FILES['attachment']['name']);
                        }
                        $upload = wp_handle_upload($_FILES['attachment'], array('test_form' => false));
                        if (!isset($upload['error'])) $attachment_url = $upload['url'];
                    }
                } else {
                    $upload = wp_handle_upload($_FILES['attachment'], array('test_form' => false));
                    if (!isset($upload['error'])) $attachment_url = $upload['url'];
                }
            }
        }

        if (!$target_user_id || (empty($message) && empty($attachment_url))) {
            YBT_API_Response::error('Target user and message or attachment required', 'missing_data');
        }

        global $wpdb;
        $user_info = get_userdata($target_user_id);
        if (!$user_info) YBT_API_Response::error('User not found', 'not_found', 404);

        $result = $wpdb->insert($wpdb->prefix . 'ybt_chat', array(
            'user_id' => $target_user_id,
            'username' => $user_info->user_login,
            'message' => $message,
            'attachment' => $attachment_url,
            'is_admin' => 1,
            'date_created' => current_time('mysql')
        ));

        if ($result) {
            if (class_exists('YBT_Notifications')) {
                $notif_message = !empty($message) ? $message : 'Sent an image';
                YBT_Notifications::send_tracking_update($target_user_id, 'New Message', 'Support: ' . $notif_message);
            }
            YBT_API_Response::success(null, 'Message sent');
        } else {
            YBT_API_Response::error('Failed to send message', 'insert_failed');
        }
    }
}

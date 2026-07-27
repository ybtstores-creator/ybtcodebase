<?php
/**
 * YBT API Authentication Handler
 */

if (!defined('ABSPATH')) exit;

class YBT_API_Auth_Handler extends YBT_API_Handler_Base {

    /**
     * Mobile Login
     */
    public function login() {
        // Security: Enforce HTTPS for API authentication
        if (!is_ssl() && php_sapi_name() !== 'cli') {
            YBT_API_Response::error('Security error: Please use HTTPS', 'https_required', 403);
        }
        
        $username = $this->get_param('username');
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($username) || empty($password)) {
            YBT_API_Response::error('Username and password required', 'missing_credentials');
        }

        $creds = array(
            'user_login'    => $username,
            'user_password' => $password,
            'remember'      => true
        );

        $user = wp_signon($creds, false);

        if (is_wp_error($user)) {
            $this->log('Login failed', 'warning', array('username' => $username, 'error' => $user->get_error_message()));
            YBT_API_Response::error('Invalid credentials or user does not exist', 'invalid_login', 401);
        }

        $this->log('Login successful', 'info', array('username' => $username, 'user_id' => $user->ID));

        // Generate JWT token
        $token = YBT_API_Helper::generate_token($user->ID);

        // Register FCM Token if provided
        $fcm_token = $this->get_param('fcm_token');
        if (!empty($fcm_token) && class_exists('YBT_Notifications')) {
            YBT_Notifications::register_token($user->ID, $fcm_token, 'android');
        }

        $custom_user_id = get_user_meta($user->ID, 'ybt_custom_user_id', true) ?: 'Pending';

        YBT_API_Response::success(array(
            'user_id' => $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'custom_user_id' => $custom_user_id,
            'role' => user_can($user->ID, 'manage_options') ? 'admin' : 'user',
            'is_admin' => user_can($user->ID, 'manage_options'),
            'token' => $token
        ), 'Login successful');
    }

    /**
     * Mobile Registration
     */
    public function register() {
        $username = $this->get_param('username');
        $email = $this->get_param('email', '', 'email');
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $mobile_number = $this->get_param('mobile_number');

        if (empty($username) || empty($email) || empty($password) || empty($mobile_number)) {
            YBT_API_Response::error('All fields are required', 'missing_fields');
        }

        // Delegate validation & creation to the shared registration function
        $user_id = ybt_register_new_user($username, $email, $password, $mobile_number);

        if (is_wp_error($user_id)) {
            YBT_API_Response::error($user_id->get_error_message(), 'registration_failed');
        }

        $next_id = get_user_meta($user_id, 'ybt_custom_user_id', true);

        if (function_exists('ybt_log_activity')) {
            ybt_log_activity($user_id, 'register', "User registered via REST API");
        }

        $this->log('New user registered', 'info', array('user_id' => $user_id, 'username' => $username, 'custom_id' => $next_id));

        YBT_API_Response::success(array('custom_user_id' => $next_id), 'Registration successful! Please login.');
    }

    /**
     * Update FCM Token
     */
    public function update_fcm() {
        $this->authenticate();

        $fcm_token = $this->get_param('fcm_token');
        $device_type = $this->get_param('device_type', 'android');

        if (empty($fcm_token)) {
            YBT_API_Response::error('FCM token required', 'missing_token');
        }

        if (class_exists('YBT_Notifications')) {
            YBT_Notifications::register_token($this->user_id, $fcm_token, $device_type);
            YBT_API_Response::success(null, 'FCM token updated');
        } else {
            YBT_API_Response::error('Notification system not available', 'system_error', 503);
        }
    }

    /**
     * Unregister FCM Token (Logout)
     */
    public function unregister_fcm() {
        // We don't necessarily need authentication here to logout,
        // but we should at least check if the token is provided.
        $fcm_token = $this->get_param('fcm_token');

        if (empty($fcm_token)) {
            YBT_API_Response::error('FCM token required', 'missing_token');
        }

        if (class_exists('YBT_Notifications')) {
            YBT_Notifications::unregister_token($fcm_token);
            YBT_API_Response::success(null, 'FCM token unregistered');
        } else {
            YBT_API_Response::error('Notification system not available', 'system_error', 503);
        }
    }
}

<?php
/**
 * YBT_Auth_Ajax — AJAX handlers for the authentication domain.
 *
 * Thin HTTP adapters for login, registration, profile update, and password reset.
 *
 * @package YBT_Packer
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Auth_Ajax extends YBT_Ajax_Handler {

    protected static function actions(): array {
        return [
            'ybt_ajax_login'              => 'handle_login',
            'ybt_register_user'           => 'handle_register',
            'ybt_update_profile'          => 'handle_update_profile',
            'ybt_reset_password_request'  => 'handle_reset_password_request',
        ];
    }

    protected static function nonce_action(): string {
        return 'ybt_nonce';
    }

    protected static function required_capability(): string {
        return 'public';
    }

    /**
     * Register with nopriv for login/register/reset handlers.
     */
    public static function register(): void {
        $handler_class = static::class;
        $instance = new $handler_class();
        $actions = static::actions();

        // Login and register are public
        add_action('wp_ajax_ybt_ajax_login', [$instance, 'handle_login']);
        add_action('wp_ajax_nopriv_ybt_ajax_login', [$instance, 'handle_login']);
        add_action('wp_ajax_nopriv_ybt_register_user', [$instance, 'handle_register']);
        add_action('wp_ajax_nopriv_ybt_reset_password_request', [$instance, 'handle_reset_password_request']);

        // Profile update requires login
        add_action('wp_ajax_ybt_update_profile', [$instance, 'handle_update_profile']);
    }

    // =========================================================================
    // HANDLERS
    // =========================================================================

    public function handle_login(): void {
        $enforce_https = get_option('ybt_enforce_https', '1') === '1';
        $is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

        if ($enforce_https && !is_ssl() && !$is_local) {
            wp_send_json_error('Security error: Please use HTTPS to log in.');
            return;
        }

        if (!$this->verify_nonce()) return;

        if (!$this->check_rate_limit('login_attempts', 5, 300)) return;

        $username = $this->param('username');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']) && $_POST['remember'] === 'on';

        if (empty($username) || empty($password)) {
            wp_send_json_error('Username and password are required');
            return;
        }

        $user = wp_signon([
            'user_login'    => $username,
            'user_password' => $password,
            'remember'      => $remember,
        ], is_ssl());

        if (is_wp_error($user)) {
            if (function_exists('ybt_log_activity')) {
                ybt_log_activity(0, 'login_failed', "Failed login for $username");
            }
            wp_send_json_error('Invalid username or password.');
            return;
        }

        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, $remember, is_ssl());

        if (function_exists('ybt_log_activity')) {
            ybt_log_activity($user->ID, 'login', 'User logged in successfully.');
        }

        $mobile_token = '';
        if (isset($_POST['generate_token'])) {
            $mobile_token = ybt_generate_mobile_token($user->ID);
        }

        wp_send_json_success([
            'message'  => 'Login successful',
            'redirect' => home_url('/dashboard/'),
            'token'    => $mobile_token,
        ]);
    }

    public function handle_register(): void {
        $enforce_https = get_option('ybt_enforce_https', '1') === '1';
        $is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

        if ($enforce_https && !is_ssl() && !$is_local) {
            wp_send_json_error('Security error: Please use HTTPS to register.');
            return;
        }

        if (!$this->verify_nonce()) return;

        if (!$this->check_rate_limit('registration', 3, 3600)) return;

        $username      = $this->param('username');
        $email         = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $mobile_number = $this->param('mobile_number');
        $password      = $_POST['password'] ?? '';

        $user_id = ybt_register_new_user($username, $email, $password, $mobile_number);

        if (is_wp_error($user_id)) {
            wp_send_json_error($user_id->get_error_message());
            return;
        }

        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        if (function_exists('ybt_log_activity')) {
            ybt_log_activity($user_id, 'register', 'New user registered.');
        }

        wp_send_json_success('Registration successful');
    }

    public function handle_update_profile(): void {
        if (!$this->verify_nonce()) return;
        if (!$this->require_login()) return;

        $user_id       = $this->user_id();
        $mobile_number = $this->param('mobile_number');

        update_user_meta($user_id, 'ybt_mobile_number', $mobile_number);

        if (function_exists('ybt_log_activity')) {
            ybt_log_activity($user_id, 'profile_update', 'User updated their mobile number.');
        }

        wp_send_json_success('Profile updated successfully');
    }

    public function handle_reset_password_request(): void {
        $enforce_https = get_option('ybt_enforce_https', '1') === '1';
        $is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

        if ($enforce_https && !is_ssl() && !$is_local) {
            wp_send_json_error('Security error: Please use HTTPS.');
            return;
        }

        if (!$this->verify_nonce()) return;

        if (!$this->check_rate_limit('password_reset_request', 3, 900)) return;

        $user_login = $this->param('user_login');
        if (empty($user_login)) {
            wp_send_json_error('Username or email required');
            return;
        }

        $user = get_user_by('login', $user_login) ?: get_user_by('email', $user_login);

        if (!$user) {
            wp_send_json_success('If that account exists, a reset link has been sent.');
            return;
        }

        $key = get_password_reset_key($user);
        if (is_wp_error($key)) {
            wp_send_json_error('Reset failed');
            return;
        }

        $reset_url = home_url("/reset-password/?key=$key&login=" . rawurlencode($user->user_login));

        $site_name = get_bloginfo('name');
        $subject   = "Password Reset - $site_name";

        $message = sprintf(
            '<html><body>
            <div style="max-width: 600px; margin: 0 auto; padding: 20px; font-family: Arial, sans-serif;">
                <h2 style="color: #10b981;">Password Reset Request</h2>
                <p>Hello %s,</p>
                <p>You requested a password reset for your account at %s.</p>
                <p><a href="%s" style="background: #10b981; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">Reset Your Password</a></p>
                <p>Or copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #666;">%s</p>
                <p>This link will expire in 24 hours.</p>
                <p>If you did not request this, please ignore this email.</p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="color: #999; font-size: 12px;">This is an automated message from %s</p>
            </div>
            </body></html>',
            esc_html($user->display_name),
            esc_html($site_name),
            esc_url($reset_url),
            esc_url($reset_url),
            esc_html($site_name)
        );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        ];

        wp_mail($user->user_email, $subject, $message, $headers);

        wp_send_json_success('Instructions sent to your email.');
    }
}

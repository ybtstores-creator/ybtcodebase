<?php
/**
 * YBT Password Reset Notification
 * Sends email notification when admin resets a user's password
 */

if (!defined('ABSPATH')) exit;

/**
 * Send notification email when admin resets a user's password
 *
 * @param int    $user_id  The user whose password was reset
 * @param string $admin_ip IP address of the admin performing the reset
 */
function ybt_notify_password_reset($user_id, $admin_ip = '') {
    $user = get_userdata($user_id);
    if (!$user || empty($user->user_email)) return;

    $admin_id = get_current_user_id();
    $admin_user = get_userdata($admin_id);
    $admin_name = $admin_user ? $admin_user->display_name : 'System';
    $site_name  = get_bloginfo('name');
    $reset_time = current_time('mysql');

    $subject = sprintf('[%s] Your Password Has Been Reset', $site_name);

    $message = sprintf(
        "Hello %s,\n\n" .
        "Your password on %s was reset by an administrator.\n\n" .
        "Reset Details:\n" .
        "  - Performed by: %s\n" .
        "  - Time: %s\n" .
        "  - IP Address: %s\n\n" .
        "If you did not request this change, please contact support immediately.\n\n" .
        "Thank you,\n%s Team",
        $user->display_name,
        $site_name,
        $admin_name,
        $reset_time,
        $admin_ip ?: 'N/A',
        $site_name
    );

    wp_mail($user->user_email, $subject, $message);
}

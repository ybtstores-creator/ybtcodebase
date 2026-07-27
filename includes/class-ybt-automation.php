<?php
/**
 * YBT Automation & Notifications Engine
 * Handles status emails, daily reports, and background maintenance.
 *
 * @package YBT_Packer
 * @version 1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class YBT_Automation {

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // 1. Status Change Emails
        add_action('ybt_tracking_updated', array($this, 'on_tracking_updated'), 10, 2);

        // 2. Scheduled Tasks
        add_action('ybt_daily_automation', array($this, 'run_daily_tasks'));
        add_action('ybt_weekly_maintenance', array($this, 'run_weekly_tasks'));
        add_filter('cron_schedules', array($this, 'add_cron_schedules'));

        // Register schedules on init
        add_action('init', array($this, 'register_schedules'));
    }

    /**
     * Add custom WP-Cron intervals used by this plugin.
     */
    public function add_cron_schedules($schedules) {
        if (!isset($schedules['weekly'])) {
            $schedules['weekly'] = array(
                'interval' => WEEK_IN_SECONDS,
                'display'  => __('Once Weekly', 'ybt-packer')
            );
        }

        return $schedules;
    }

    /**
     * Register WP-Cron schedules
     */
    public function register_schedules() {
        if (!wp_next_scheduled('ybt_daily_automation')) {
            wp_schedule_event(time(), 'daily', 'ybt_daily_automation');
        }
        if (!wp_next_scheduled('ybt_weekly_maintenance')) {
            wp_schedule_event(time(), 'weekly', 'ybt_weekly_maintenance');
        }
    }

    /**
     * Hook: When tracking status changes
     * @param int|string $tracking_id Tracking ID or empty string
     * @param string $new_status New status value
     */
    public function on_tracking_updated($tracking_id = '', $new_status = '') {
        // Ensure notifications are enabled
        if (!get_option('ybt_email_notifications_enabled', 1)) {
            return;
        }

        // Validate tracking_id
        if (empty($tracking_id) || !is_numeric($tracking_id)) {
            return;
        }

        global $wpdb;
        $item = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE id = %d",
            $tracking_id
        ));

        if (!$item) return;

        // Use provided status or fallback to item status
        if (empty($new_status)) {
            $new_status = $item->status;
        }

        // Find user email
        $user_email = '';
        if ($item->user_id) {
            $user = get_user_by('ID', $item->user_id);
            if ($user && $user->user_email) {
                $user_email = $user->user_email;
            }
        }

        // Send email if we have an address
        if ($user_email) {
            $this->send_status_update_email($item, $new_status, $user_email);
        }
    }

    /**
     * Send professional HTML status update email.
     * Delegates to YBT_Email_Templates for the HTML rendering.
     */
    private function send_status_update_email($item, $status, $to_email) {
        $from_email = get_option('ybt_email_from_email', get_option('admin_email'));
        $from_name = get_option('ybt_email_from_name', get_bloginfo('name'));

        $status_label = ucfirst(str_replace('_', ' ', $status));
        $subject = sprintf('[%s] Status Update: %s for %s', get_bloginfo('name'), $status_label, $item->tracking_number);

        $html = class_exists('YBT_Email_Templates')
            ? YBT_Email_Templates::status_update($item, $status)
            : self::fallback_status_email($item, $status, $status_label);

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            sprintf('From: %s <%s>', $from_name, $from_email)
        );

        wp_mail($to_email, $subject, $html, $headers);
    }

    /**
     * Fallback status email if YBT_Email_Templates is not loaded.
     */
    private static function fallback_status_email($item, $status, $status_label) {
        $icon = match($status) { 'received' => '📥', 'packed' => '✅', 'completed' => '🚛', default => '📦' };
        return '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;background:#fff;border-radius:8px;overflow:hidden;">'
            . '<div style="background:#228B22;padding:20px;text-align:center;color:#fff;"><h1>' . $icon . ' Status Updated</h1></div>'
            . '<div style="padding:30px;"><p>Hello <strong>' . esc_html($item->username) . '</strong>,</p>'
            . '<p>Your package ' . esc_html($item->tracking_number) . ' is now <strong>' . esc_html($status_label) . '</strong>.</p></div></div>';
    }

    /**
     * Run daily automation tasks
     */
    public function run_daily_tasks() {
        $this->send_admin_daily_report();
        $this->escalate_stale_parcels();
    }

    /**
     * Run weekly maintenance
     */
    public function run_weekly_tasks() {
        $this->optimize_database();
    }

    /**
     * Compile and send a daily summary to the admin.
     * Delegates to YBT_Email_Templates for the HTML rendering.
     */
    private function send_admin_daily_report() {
        global $wpdb;
        $admin_email = get_option('admin_email');

        $today = date('Y-m-d');
        $received_today = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking WHERE DATE(date_received) = %s", $today));
        $packed_today = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking WHERE status = 'packed' AND DATE(date_packed) = %s", $today));
        $pipeline = $wpdb->get_results("SELECT status, COUNT(*) as count FROM {$wpdb->prefix}ybt_tracking GROUP BY status");

        $subject = sprintf('📊 YBT Warehouse Daily Report — %s', date('F j, Y'));

        $html = class_exists('YBT_Email_Templates')
            ? YBT_Email_Templates::daily_report([
                'received_today' => $received_today,
                'packed_today'   => $packed_today,
                'pipeline'       => $pipeline,
            ])
            : '<h2>Daily Report</h2><p>Received: ' . intval($received_today) . ' | Packed: ' . intval($packed_today) . '</p>';

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        wp_mail($admin_email, $subject, $html, $headers);
    }

    /**
     * Flag parcels sitting in "received" for too long.
     * Delegates to YBT_Email_Templates for the email body.
     */
    private function escalate_stale_parcels() {
        global $wpdb;
        $stale_days = 7;
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-$stale_days days"));

        $stale_items = $wpdb->get_results($wpdb->prepare(
            "SELECT id, tracking_number, username FROM {$wpdb->prefix}ybt_tracking
             WHERE status = 'received' AND date_received IS NOT NULL AND date_received < %s",
            $cutoff_date
        ));

        if (!empty($stale_items)) {
            $admin_email = get_option('admin_email');
            $count = count($stale_items);

            $msg = class_exists('YBT_Email_Templates')
                ? YBT_Email_Templates::stale_parcels_alert($stale_items)
                : "The following $count parcels have been in 'received' status for more than $stale_days days. Please check these items.";

            wp_mail($admin_email, "⚠️ Stale Parcels Alert ($count items)", $msg);
        }
    }

    /**
     * Optimize database tables
     */
    private function optimize_database() {
        global $wpdb;
        $tables = array(
            $wpdb->prefix . 'ybt_tracking',
            $wpdb->prefix . 'ybt_cartons',
            $wpdb->prefix . 'ybt_invoices',
            $wpdb->prefix . 'ybt_security_log'
        );

        foreach ($tables as $table) {
            $wpdb->query("OPTIMIZE TABLE $table");
        }
    }
}

// Initialized via main plugin file

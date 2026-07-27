<?php
/**
 * YBT_Bulk_Ajax — AJAX handlers for bulk tracking operations.
 *
 * Consolidates the 4 procedural bulk AJAX handlers from bulk-operations.php.
 * Follows the YBT_Ajax_Handler pattern for consistency.
 *
 * @since   3.7
 * @package YBT_Packer
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Bulk_Ajax extends YBT_Ajax_Handler {

    protected static function actions(): array {
        return [
            'ybt_bulk_update_status' => 'handle_bulk_update_status',
            'ybt_bulk_delete_items'  => 'handle_bulk_delete_items',
            'ybt_bulk_assign_user'   => 'handle_bulk_assign_user',
            'ybt_bulk_import'        => 'handle_bulk_import',
        ];
    }

    protected static function nonce_action(): string {
        return 'ybt_admin_nonce';
    }

    // =========================================================================
    // HANDLERS
    // =========================================================================

    /**
     * Bulk update status for multiple tracking items.
     */
    public function handle_bulk_update_status(): void {
        if (!$this->verify_nonce() || !$this->require_admin()) return;

        $tracking_ids_raw = $this->param('tracking_ids');
        $status = $this->param('status');

        $ids = array_map('intval', explode(',', $tracking_ids_raw));
        $ids = array_filter(array_unique($ids));

        if (count($ids) > YBT_Tracking_Module::MAX_BULK_ITEMS) {
            wp_send_json_error('Too many items. Maximum ' . YBT_Tracking_Module::MAX_BULK_ITEMS . ' items per bulk operation.');
            return;
        }

        if (empty($ids) || empty($status)) {
            wp_send_json_error('Invalid input');
            return;
        }

        if (!in_array($status, YBT_Tracking_Module::STATUSES, true)) {
            wp_send_json_error('Invalid status value');
            return;
        }

        $updated = ybt_tracking_batch()->bulk_update_status($ids, $status);

        do_action('ybt_bulk_operation_complete');
        wp_send_json_success("{$updated} items updated.");
    }

    /**
     * Bulk delete multiple tracking items.
     */
    public function handle_bulk_delete_items(): void {
        if (!$this->verify_nonce() || !$this->require_admin()) return;

        $tracking_ids_raw = $this->param('tracking_ids');
        $ids = array_map('intval', explode(',', $tracking_ids_raw));
        $ids = array_filter(array_unique($ids));

        if (empty($ids)) {
            wp_send_json_error('No items selected');
            return;
        }

        $deleted = ybt_tracking_batch()->bulk_delete($ids);

        do_action('ybt_bulk_operation_complete');
        wp_send_json_success("{$deleted} items deleted.");
    }

    /**
     * Bulk assign tracking items to a user.
     */
    public function handle_bulk_assign_user(): void {
        if (!$this->verify_nonce() || !$this->require_admin()) return;

        global $wpdb;

        $ids = array_map('intval', explode(',', $this->param('tracking_ids')));
        $username = $this->param('username');
        $user = get_user_by('login', $username);
        if (!$user) {
            wp_send_json_error('User not found');
            return;
        }

        $ids = array_filter($ids);
        if (empty($ids)) {
            wp_send_json_error('No items selected');
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}ybt_tracking SET user_id = %d, username = %s WHERE id IN ($placeholders)",
            array_merge([$user->ID, $user->user_login], $ids)
        ));

        do_action('ybt_bulk_operation_complete');
        wp_send_json_success(count($ids) . " items assigned to " . $username);
    }

    /**
     * Bulk import tracking numbers from CSV.
     */
    public function handle_bulk_import(): void {
        if (!$this->verify_nonce() || !$this->require_admin()) return;

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('File upload failed.');
            return;
        }

        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
        $headers = fgetcsv($file);
        if (!$headers) {
            fclose($file);
            wp_send_json_error('Empty CSV');
            return;
        }

        $user_id = $this->user_id();
        $username = wp_get_current_user()->user_login;
        $items = [];
        $count = 0;

        while (($data = fgetcsv($file)) !== false) {
            $raw_value = isset($data[0]) ? trim($data[0]) : '';
            if (!empty($raw_value) && preg_match('/^([=+\-@])/', $raw_value)) {
                $raw_value = "\t" . $raw_value;
            }
            $tracking_number = strtoupper(sanitize_text_field($raw_value));
            if (empty($tracking_number)) continue;

            $items[] = [
                'tracking_number' => $tracking_number,
                'user_id'         => $user_id,
                'username'        => $username,
                'status'          => 'received',
                'shipping_method' => 'sea',
                'date_received'   => current_time('mysql'),
            ];
            $count++;
        }
        fclose($file);

        if ($count > 0) {
            ybt_tracking_batch()->bulk_create($items);
            do_action('ybt_bulk_operation_complete');
        }

        wp_send_json_success("Imported {$count} items.");
    }
}

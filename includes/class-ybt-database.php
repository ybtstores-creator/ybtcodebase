<?php
/**
 * YBT Database — Thin query helper and table-name resolver.
 *
 * Schema definitions, version checking, and table creation live in YBT_Migration.
 * This class provides:
 *   - Table name whitelist (read from YBT_Migration)
 *   - create_tables() facade → delegates to YBT_Migration::run_all()
 *   - safe_add_column() / ensure_tracking_indexes() → delegates to YBT_Migration
 *   - safe_truncate_table() with confirmation guard
 *
 * @package YBT_Packer
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Database {

    // =========================================================================
    // TABLE CREATION (delegated to YBT_Migration)
    // =========================================================================

    /**
     * Create or update all database tables.
     * Delegates to YBT_Migration::run_all().
     */
    public static function create_tables() {
        return YBT_Migration::run_all();
    }

    /**
     * Create/update only the invoices table (called by YBT_Invoice on demand).
     */
    public static function create_invoices_table() {
        return YBT_Migration::create_invoices_table();
    }

    // =========================================================================
    // SAFE COLUMN / INDEX (delegated to YBT_Migration)
    // =========================================================================

    /**
     * Safely add a column if it doesn't exist.
     * @see YBT_Migration::safe_add_column()
     */
    public static function safe_add_column($table_name, $column_name, $column_definition) {
        return YBT_Migration::safe_add_column($table_name, $column_name, $column_definition);
    }

    /**
     * Ensure critical indexes exist for the tracking table.
     * @deprecated Use YBT_Migration::ensure_indexes() directly.
     */
    public static function ensure_tracking_indexes($table_name) {
        return YBT_Migration::ensure_indexes($table_name, array(
            'idx_status'          => 'status',
            'idx_user_id'         => 'user_id',
            'idx_username'        => 'username(50)',
            'idx_date_added'      => 'date_added',
            'idx_date_received'   => 'date_received',
            'idx_date_completed'  => 'date_completed',
            'idx_shipping_method' => 'shipping_method(20)',
            'idx_batch_id'        => 'batch_id(50)',
            'idx_is_complete'     => 'is_complete',
            'idx_status_user'     => 'status, user_id',
            'idx_status_username' => 'status, username(20)',
            'idx_user_status'     => 'user_id, status',
            'idx_username_status' => 'username(20), status',
        ));
    }

    // =========================================================================
    // TABLE VALIDATION
    // =========================================================================

    /**
     * Validate a full table name against the whitelist.
     * @see YBT_Migration::validate_table_name()
     */
    private static function validate_table_name($full_table_name) {
        return YBT_Migration::validate_table_name($full_table_name);
    }

    // =========================================================================
    // SAFE TRUNCATE
    // =========================================================================

    /**
     * Safe table truncation with explicit confirmation.
     */
    public static function safe_truncate_table($table_name) {
        global $wpdb;

        if (!YBT_Migration::validate_table_name($table_name)) {
            throw new Exception('Invalid table name');
        }

        if (!isset($_REQUEST['confirm_truncate']) || $_REQUEST['confirm_truncate'] !== 'YES_I_AM_SURE') {
            throw new Exception('Truncation requires explicit confirmation');
        }

        error_log('YBT: Table truncated - ' . $table_name . ' by user ' . get_current_user_id());

        return $wpdb->query("TRUNCATE TABLE {$wpdb->prefix}{$table_name}");
    }
}

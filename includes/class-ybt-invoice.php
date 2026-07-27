<?php
/**
 * YBT_Invoice — Invoice generation business logic.
 *
 * Since v3.7, email/notification is handled by YBT_Invoice_Notifier and
 * all AJAX handlers live in YBT_Invoice_Ajax.  This module owns:
 *   - Invoice number generation
 *   - Line item calculation from batch data
 *   - Database insert
 *   - Hook into tracking status changes
 *
 * @since   3.7  Decomposed from monolithic class.
 * @package YBT_Packer
 */

if (!defined('ABSPATH')) exit;

class YBT_Invoice {

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('ybt_tracking_updated', array($this, 'on_tracking_updated'), 10, 2);
        add_action('ybt_bulk_operation_complete', array($this, 'on_bulk_operation_complete'));
    }

    /**
     * @deprecated Use YBT_Migration::create_invoices_table() directly.
     */
    public static function create_table() {
        if (class_exists('YBT_Migration')) {
            YBT_Migration::create_invoices_table();
        } elseif (class_exists('YBT_Database')) {
            YBT_Database::create_invoices_table();
        }
    }

    /* ─── Invoice number generation ─────────────────────────────────── */

    private function generate_invoice_number() {
        $prefix     = get_option('ybt_invoice_prefix', 'INV');
        $date_part  = date('Ymd');
        global $wpdb;
        $table      = $wpdb->prefix . 'ybt_invoices';

        $last = $wpdb->get_var($wpdb->prepare(
            "SELECT invoice_number FROM {$table} WHERE invoice_number LIKE %s ORDER BY id DESC LIMIT 1",
            $prefix . '-' . $date_part . '%'
        ));

        $seq = $last ? intval(end(explode('-', $last))) + 1 : 1;

        return $prefix . '-' . $date_part . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /* ─── Status change hooks ────────────────────────────────────────── */

    public function on_tracking_updated($tracking_id, $new_status = '') {
        if ($new_status !== 'packed') return;

        global $wpdb;
        $item = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE id = %d", $tracking_id
        ));
        if (!$item || empty($item->batch_id)) return;

        if (class_exists('YBT_Packing_Module')) {
            $packing = new YBT_Packing_Module();
            if ($packing->is_batch_fully_packed($item->batch_id)) {
                $this->generate_invoice_for_batch($item->batch_id);
            }
        } else {
            $unpacked = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking WHERE batch_id = %s AND status NOT IN ('packed','completed')",
                $item->batch_id
            ));
            if ($unpacked == 0) {
                $this->generate_invoice_for_batch($item->batch_id);
            }
        }
    }

    public function on_bulk_operation_complete() {
        if (class_exists('YBT_Packing_Module')) {
            $packing = new YBT_Packing_Module();
            foreach ($packing->find_batches_without_invoices() as $batch_id) {
                if ($packing->is_batch_fully_packed($batch_id)) {
                    $this->generate_invoice_for_batch($batch_id);
                }
            }
            return;
        }

        global $wpdb;
        $tracking_t = $wpdb->prefix . 'ybt_tracking';
        $invoice_t  = $wpdb->prefix . 'ybt_invoices';

        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $invoice_t)) !== $invoice_t) {
            if (class_exists('YBT_Migration')) YBT_Migration::create_invoices_table();
            elseif (class_exists('YBT_Database')) YBT_Database::create_invoices_table();
        }

        $packed_batches = $wpdb->get_col(
            "SELECT DISTINCT batch_id FROM {$tracking_t} WHERE batch_id IS NOT NULL AND status = 'packed'
             AND batch_id NOT IN (SELECT batch_id FROM {$invoice_t} WHERE status != 'cancelled')"
        );

        foreach ($packed_batches as $batch_id) {
            $unpacked = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$tracking_t} WHERE batch_id = %s AND status NOT IN ('packed','completed')",
                $batch_id
            ));
            if ($unpacked == 0) $this->generate_invoice_for_batch($batch_id);
        }
    }

    /* ─── Core: generate invoice for a batch ─────────────────────────── */

    public function generate_invoice_for_batch($batch_id) {
        global $wpdb;
        $tracking_t = $wpdb->prefix . 'ybt_tracking';
        $cartons_t  = $wpdb->prefix . 'ybt_cartons';
        $invoice_t  = $wpdb->prefix . 'ybt_invoices';

        // Ensure table exists
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $invoice_t)) !== $invoice_t) {
            if (class_exists('YBT_Migration')) YBT_Migration::create_invoices_table();
            elseif (class_exists('YBT_Database')) YBT_Database::create_invoices_table();
        }

        // Prevent duplicates
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$invoice_t} WHERE batch_id = %s AND status != 'cancelled'", $batch_id
        ));
        if ($existing) return $existing;

        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$tracking_t} WHERE batch_id = %s ORDER BY tracking_number ASC", $batch_id
        ));
        if (empty($items)) return false;

        $cartons = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$cartons_t} WHERE batch_id = %s ORDER BY carton_number ASC", $batch_id
        ));

        // Build line items and calculate totals
        $username      = $items[0]->username ?: 'Anonymous';
        $user_id       = $items[0]->user_id ?: 0;
        $total_weight  = 0;
        $subtotal      = 0;
        $currency      = 'CNY';
        $line_items    = array();
        $shipping_addr = '';

        foreach ($items as $item) {
            if (empty($shipping_addr) && !empty($item->shipping_address)) {
                $shipping_addr = $item->shipping_address;
            }
            $line_items[] = array(
                'type'            => 'tracking',
                'tracking_number' => $item->tracking_number,
                'description'     => $item->description ?: 'Package',
                'item_count'      => $item->item_count ?: 1,
                'shipping_method' => $item->shipping_method ?: 'sea',
                'weight'          => $item->weight_kg ?: 0,
            );
        }

        foreach ($cartons as $carton) {
            $total_weight += floatval($carton->weight_kg);
            $subtotal     += floatval($carton->payment_amount);
            $currency      = $carton->payment_currency ?: 'CNY';
            $line_items[]  = array(
                'type'          => 'carton',
                'carton_number' => $carton->carton_number,
                'weight_kg'     => $carton->weight_kg,
                'amount'        => $carton->payment_amount,
                'currency'      => $carton->payment_currency,
                'image'         => $carton->carton_image,
            );
        }

        $exchange_rate = floatval(get_option('ybt_exchange_rate', 1));

        $invoice_data = array(
            'invoice_number'    => $this->generate_invoice_number(),
            'batch_id'          => $batch_id,
            'user_id'           => $user_id,
            'username'          => $username,
            'total_items'       => count($items),
            'total_cartons'     => count($cartons),
            'total_weight'      => $total_weight,
            'subtotal'          => $subtotal,
            'currency'          => $currency,
            'exchange_rate'     => $exchange_rate > 0 ? $exchange_rate : 1,
            'deduction'         => 0,
            'deduction_currency'=> $currency,
            'grand_total'       => $subtotal,
            'status'            => 'draft',
            'notes'             => '',
            'shipping_address'  => $shipping_addr,
            'line_items'        => wp_json_encode($line_items),
            'generated_by'      => get_current_user_id(),
            'date_created'      => current_time('mysql'),
        );

        $result = $wpdb->insert($invoice_t, $invoice_data);

        if ($result) {
            $invoice_id = $wpdb->insert_id;

            if (function_exists('ybt_log_security_event')) {
                ybt_log_security_event('INVOICE_AUTO_GENERATED', array(
                    'invoice_id'     => $invoice_id,
                    'invoice_number' => $invoice_data['invoice_number'],
                    'batch_id'       => $batch_id,
                    'username'       => $username,
                    'total'          => $subtotal . ' ' . $currency,
                ));
            }

            // Delegate notification to YBT_Invoice_Notifier
            ybt_invoice_notifier()->send_notification($invoice_id);

            return $invoice_id;
        }

        return false;
    }
}

add_action('plugins_loaded', function() {
    YBT_Invoice::instance();
}, 25);

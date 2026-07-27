<?php
/**
 * YBT API Tracking Handler — Thin adapter for mobile apps.
 * All business logic lives in YBT_Tracking_Module (class-ybt-tracking-module.php).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class YBT_API_Tracking_Handler extends YBT_API_Handler_Base {

    /**
     * Get user dashboard stats
     */
    public function get_dashboard_stats() {
        $this->authenticate();

        $user  = get_userdata( $this->user_id );
        $counts = YBT_Tracking_Queries::get_user_status_counts( $this->user_id, $user->user_login );

        $stats = array(
            'not_received'         => $counts['not_received'],
            'received'             => $counts['received'],
            'packing_in_progress'  => $counts['packing_in_progress'],
            'packed'               => $counts['packed'],
            'completed'            => $counts['completed'],
        );

        $custom_user_id = get_user_meta( $this->user_id, 'ybt_custom_user_id', true ) ?: 'Pending';

        YBT_API_Response::success( array(
            'stats'     => $stats,
            'user_info' => array(
                'username'        => $user->user_login,
                'display_name'    => $user->display_name,
                'email'           => $user->user_email,
                'custom_user_id'  => $custom_user_id,
                'role'            => $this->is_admin ? 'admin' : 'user',
                'is_admin'        => $this->is_admin,
            ),
        ) );
    }

    /**
     * Get tracking items (mobile app)
     */
    public function get_tracking_items() {
        $this->authenticate();

        $user   = get_userdata( $this->user_id );
        $status = $this->get_param( 'status', 'received', 'text', 'get' );
        $search = $this->get_param( 'search', '', 'text', 'get' );
        $limit  = $this->get_param( 'limit', 25, 'int', 'get' );
        $offset = $this->get_param( 'offset', 0, 'int', 'get' );

        $items = YBT_Tracking_Queries::get_for_user(
            $this->user_id,
            $user->user_login,
            $status,
            $search,
            $limit,
            $offset
        );

        YBT_API_Response::success( array( 'items' => $items ) );
    }

    /**
     * Add tracking number (mobile app)
     */
    public function add_tracking() {
        $this->authenticate();

        $user            = get_userdata( $this->user_id );
        $tracking_number = strtoupper( trim( $this->get_param( 'tracking_number' ) ) );
        $description     = $this->get_param( 'description' );
        $shipping_method = $this->get_param( 'shipping_method', 'sea' );
        $item_count      = $this->get_param( 'item_count', 1, 'int' );

        if ( empty( $tracking_number ) ) {
            YBT_API_Response::error( 'Tracking number required', 'missing_tracking' );
        }

        $result = ybt_tracking_batch()->add_or_claim( array(
            'tracking_number' => $tracking_number,
            'user_id'         => $this->user_id,
            'username'        => $user->user_login,
            'description'     => $description,
            'shipping_method' => $shipping_method,
            'item_count'      => $item_count,
        ) );

        if ( $result['action'] === 'error' ) {
            YBT_API_Response::error( $result['message'], 'insert_failed' );
        } elseif ( $result['action'] === 'created' ) {
            $item = ybt_tracking()->get_by_id( $result['id'] );
            if ( function_exists( 'ybt_log_activity' ) ) {
                ybt_log_activity( $this->user_id, 'add_tracking', "Added tracking: {$tracking_number}" );
            }
            YBT_API_Response::success( $item, 'Tracking number added successfully' );
        } elseif ( $result['action'] === 'claimed' ) {
            if ( function_exists( 'ybt_log_activity' ) ) {
                ybt_log_activity( $this->user_id, 'claim_tracking', "Claimed anonymous tracking: {$tracking_number}" );
            }
            YBT_API_Response::success( null, 'Tracking number claimed successfully' );
        } else {
            YBT_API_Response::error( 'Tracking number already exists', 'tracking_exists' );
        }
    }

    /**
     * Claim parcel (mobile app)
     */
    public function claim_parcel() {
        $this->authenticate();

        $tracking_number = strtoupper( trim( $this->get_param( 'tracking_number' ) ) );

        if ( empty( $tracking_number ) ) {
            YBT_API_Response::error( 'Tracking number required', 'missing_tracking' );
        }

        $result = ybt_tracking()->claim_parcel( $tracking_number, $this->user_id );

        if ( is_wp_error( $result ) ) {
            $code_map = array(
                'not_found'    => array( 'Parcel not found in our records', 'not_found', 404 ),
                'already_owned' => array( 'Parcel is already in your list', 'already_owned' ),
                'assigned'     => array( 'Parcel is already assigned to another user', 'assigned_elsewhere' ),
            );
            $map = $code_map[ $result->get_error_code() ] ?? array( $result->get_error_message(), 'update_failed' );
            YBT_API_Response::error( $map[0], $map[1], $map[2] ?? 400 );
        }

        if ( function_exists( 'ybt_log_activity' ) ) {
            ybt_log_activity( $this->user_id, 'claim_parcel', "Claimed parcel: {$tracking_number}" );
        }

        $item = ybt_tracking()->get_by_tracking_number( $tracking_number );
        YBT_API_Response::success( array(
            'id'               => $item->id,
            'status'           => $item->status,
            'tracking_number'  => $item->tracking_number,
        ), 'Parcel claimed successfully!' );
    }

    /**
     * Mobile Search Tracking
     */
    public function search_tracking() {
        $this->authenticate();

        $user  = get_userdata( $this->user_id );
        $query = $this->get_param( 'query', '', 'text', 'get' );

        if ( empty( $query ) ) {
            YBT_API_Response::error( 'Query required', 'missing_query' );
        }

        global $wpdb;
        $limit  = $this->get_param( 'limit', 50, 'int', 'get' );
        $limit  = max( 1, min( $limit, 100 ) ); // clamp 1–100
        $offset = $this->get_param( 'offset', 0, 'int', 'get' );

        $items = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ybt_tracking
            WHERE (user_id = %d OR username = %s)
            AND (tracking_number LIKE %s OR description LIKE %s)
            ORDER BY date_added DESC
            LIMIT %d OFFSET %d",
            $this->user_id, $user->user_login,
            '%' . $wpdb->esc_like( $query ) . '%',
            '%' . $wpdb->esc_like( $query ) . '%',
            $limit, $offset
        ) );

        YBT_API_Response::success( array(
            'items'  => $items,
            'limit'  => $limit,
            'offset' => $offset,
        ) );
    }

    /**
     * Mobile Dashboard Info - Get bank details, warehouse address, and announcements
     */
    public function get_dashboard_info() {
        $this->authenticate();

        global $wpdb;
        $custom_user_id = get_user_meta( $this->user_id, 'ybt_custom_user_id', true ) ?: 'Pending';

        // Fetch payment settings
        $payment_settings = null;
        $table_payment = $wpdb->prefix . 'ybt_payment_settings';
        if ( ybt_table_exists( $table_payment ) ) {
            // No user input — table name is validated; prepare() with no placeholders is unnecessary.
            $payment_data = $wpdb->get_row(
                "SELECT * FROM {$table_payment} WHERE is_active = 1 ORDER BY date_created DESC LIMIT 1"
            );
            if ( $payment_data ) {
                $payment_settings = array(
                    'bank_name'      => $payment_data->bank_name,
                    'account_name'   => $payment_data->account_name,
                    'account_number' => $payment_data->account_number,
                    'qr_code_image'  => $payment_data->qr_code_image ?: null,
                );
            }
        }

        // Fetch warehouse address
        $warehouse_address = null;
        $table_warehouse = $wpdb->prefix . 'ybt_warehouse_settings';
        if ( ybt_table_exists( $table_warehouse ) ) {
            $warehouse_data = $wpdb->get_row(
                "SELECT * FROM {$table_warehouse} WHERE shipping_type = 'air' AND is_active = 1 ORDER BY date_created DESC LIMIT 1"
            );
            if ( $warehouse_data ) {
                $warehouse_address = array(
                    'address' => ybt_smart_format_address( $warehouse_data->address, $custom_user_id ),
                    'phone'   => $warehouse_data->phone,
                    'hours'   => $warehouse_data->hours,
                );
            }
        }

        // Fetch latest announcement
        $announcement = null;
        $table_messages = $wpdb->prefix . 'ybt_admin_messages';
        if ( ybt_table_exists( $table_messages ) ) {
            $message_data = $wpdb->get_row(
                "SELECT * FROM {$table_messages} ORDER BY date_created DESC LIMIT 1"
            );
            if ( $message_data ) {
                $announcement = array(
                    'message'      => $message_data->message,
                    'image_url'    => $message_data->image_url ?: null,
                    'video_url'    => $message_data->video_url ?: null,
                    'date_created' => $message_data->date_created,
                );
            }
        }

        YBT_API_Response::success( array(
            'payment_settings'  => $payment_settings,
            'warehouse_address' => $warehouse_address,
            'announcement'      => $announcement,
        ) );
    }
}

<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die(__('Unauthorized', 'ybt-packer'));
}

function ybt_advanced_search_enqueue_scripts($hook) {
    if ($hook != 'toplevel_page_ybt-packer') {
        return;
    }

    wp_enqueue_style('wp-components');
    wp_enqueue_script('ybt-admin-script', YBT_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), YBT_VERSION, true);

    wp_localize_script('ybt-admin-script', 'ybt_admin', array(
        'nonce' => wp_create_nonce('ybt_admin_nonce'),
        'ajax_url' => admin_url('admin-ajax.php'),
        'loading_text' => __('Searching...', 'ybt-packer'),
        'no_results_text' => __('No results found matching your criteria.', 'ybt-packer'),
        'error_text' => __('An error occurred. Please try again.', 'ybt-packer')
    ));
}
add_action('admin_enqueue_scripts', 'ybt_advanced_search_enqueue_scripts');

function ybt_handle_advanced_search() {
    global $wpdb;
    
    check_ajax_referer('ybt_admin_nonce', 'nonce');

    $date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
    $date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';
    $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
    $username = isset($_POST['username']) ? sanitize_text_field($_POST['username']) : '';
    $tracking = isset($_POST['tracking']) ? sanitize_text_field($_POST['tracking']) : '';

    if (!empty($date_from) && !empty($date_to)) {
        if (strtotime($date_from) > strtotime($date_to)) {
            wp_send_json_error(__('Invalid date range. "Date From" must be before "Date To".', 'ybt-packer'));
        }
    }

    // Build real database query
    $table = $wpdb->prefix . 'ybt_tracking';
    $where = array('1=1');
    $params = array();

    if (!empty($date_from)) {
        $where[] = 'date_added >= %s';
        $params[] = $date_from . ' 00:00:00';
    }

    if (!empty($date_to)) {
        $where[] = 'date_added <= %s';
        $params[] = $date_to . ' 23:59:59';
    }

    if (!empty($status)) {
        $where[] = 'status = %s';
        $params[] = $status;
    }

    if (!empty($username)) {
        $where[] = 'username LIKE %s';
        $params[] = '%' . $wpdb->esc_like($username) . '%';
    }

    if (!empty($tracking)) {
        $where[] = 'tracking_number LIKE %s';
        $params[] = '%' . $wpdb->esc_like($tracking) . '%';
    }

    $where_sql = implode(' AND ', $where);
    $sql = "SELECT * FROM $table WHERE $where_sql ORDER BY date_added DESC LIMIT 200";
    
    if (!empty($params)) {
        $results = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    } else {
        $results = $wpdb->get_results($sql, ARRAY_A);
    }

    if (!empty($results)) {
        wp_send_json_success($results);
    } else {
        wp_send_json_error(__('No results found matching your criteria.', 'ybt-packer'));
    }
}

add_action('wp_ajax_ybt_advanced_search', 'ybt_handle_advanced_search');

function ybt_display_advanced_search_page() {
    ?>
    <style>
        .ybt-search-form-card {
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border-radius: var(--ybt-radius-xl);
            box-shadow: var(--ybt-shadow-glass);
            border: 1px solid var(--ybt-glass-border);
            padding: var(--ybt-space-6);
            max-width: 1200px;
            margin: 0 auto var(--ybt-space-6);
            transition: var(--ybt-transition);
        }

        .ybt-search-form-card:hover {
            box-shadow: var(--ybt-shadow-glass-lg);
            border-color: var(--ybt-glass-border-strong);
        }

        .ybt-search-form-card .ybt-form-row {
            display: flex;
            flex-wrap: wrap;
            gap: var(--ybt-space-5);
            margin-bottom: var(--ybt-space-5);
        }

        .ybt-search-form-card .ybt-form-col {
            flex: 0 0 calc(25% - 15px);
            min-width: 200px;
        }

        .ybt-search-form-card .ybt-form-col-small {
            flex: 0 0 calc(16.666% - 14px);
            min-width: 150px;
        }

        .ybt-search-form-card .ybt-form-col-full {
            flex: 1 1 100%;
        }

        .ybt-search-form-card label {
            display: block;
            margin-bottom: var(--ybt-space-2);
            font-weight: 600;
            color: var(--ybt-text-primary);
            font-size: 13px;
        }

        .ybt-search-form-card .form-control {
            width: 100%;
            padding: var(--ybt-space-3) var(--ybt-space-4);
            border: 1.5px solid var(--ybt-border);
            border-radius: var(--ybt-radius);
            background: var(--ybt-glass-bg-light);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: var(--ybt-text-primary);
            transition: var(--ybt-transition);
            font-family: var(--ybt-font);
            font-size: 14px;
        }

        .ybt-search-form-card .form-control:focus {
            outline: none;
            border-color: var(--ybt-primary);
            box-shadow: 0 0 0 3px rgba(11, 122, 112, 0.1);
            background: rgba(255, 255, 255, 0.8);
        }

        .ybt-search-form-card .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: var(--ybt-space-3);
            margin-bottom: var(--ybt-space-5);
        }

        .ybt-search-results-card {
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border-radius: var(--ybt-radius-xl);
            box-shadow: var(--ybt-shadow-glass);
            border: 1px solid var(--ybt-glass-border);
            overflow: hidden;
            transition: var(--ybt-transition);
        }

        .ybt-search-results-card:hover {
            box-shadow: var(--ybt-shadow-glass-lg);
        }

        .ybt-search-results-card .wp-list-table {
            margin: 0;
        }

        .ybt-search-results-card .wp-list-table thead th {
            background: var(--ybt-bg-hover) !important;
            color: var(--ybt-text-muted) !important;
            font-weight: 600 !important;
            border: none !important;
            padding: var(--ybt-space-4) !important;
            font-size: 12px !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--ybt-border) !important;
        }

        .ybt-search-results-card .wp-list-table td {
            padding: var(--ybt-space-4) !important;
            border-bottom: 1px solid var(--ybt-border-light) !important;
            color: var(--ybt-text-primary);
        }

        .ybt-search-results-card .wp-list-table tbody tr:hover td {
            background: var(--ybt-bg-hover) !important;
        }

        .ybt-search-results-card .wp-list-table td strong {
            color: var(--ybt-text-primary);
            font-weight: 600;
        }

        .ybt-search-loading {
            padding: var(--ybt-space-8);
            text-align: center;
            color: var(--ybt-text-muted);
            font-size: 15px;
        }

        .ybt-search-error {
            padding: var(--ybt-space-5);
            border-left: 4px solid var(--ybt-danger);
            background: var(--ybt-danger-subtle);
            color: var(--ybt-danger);
            border-radius: var(--ybt-radius);
            margin: var(--ybt-space-5) 0;
            font-size: 14px;
        }

        .ybt-search-empty {
            padding: var(--ybt-space-8);
            text-align: center;
            color: var(--ybt-text-muted);
            font-size: 15px;
        }
    </style>

    <div class="wrap ybt-admin-wrapper">
        <div class="ybt-hero-header">
            <div class="ybt-hero-header__content">
                <i class="fas fa-search ybt-hero-header__icon"></i>
                <h1 class="ybt-hero-header__title">Advanced Search</h1>
                <p class="ybt-hero-header__subtitle">Search and filter package tracking records with precision</p>
            </div>
        </div>

        <div class="ybt-search-form-card">
            <form id="advanced-search-form">
                <div class="ybt-form-row">
                    <div class="ybt-form-col">
                        <label for="date_from"><?php _e('Date From', 'ybt-packer'); ?></label>
                        <input type="date" id="date_from" name="date_from" class="form-control">
                    </div>
                    <div class="ybt-form-col">
                        <label for="date_to"><?php _e('Date To', 'ybt-packer'); ?></label>
                        <input type="date" id="date_to" name="date_to" class="form-control">
                    </div>
                    <div class="ybt-form-col-small">
                        <label for="status"><?php _e('Status', 'ybt-packer'); ?></label>
                        <select id="status" name="status" class="form-control">
                            <option value=""><?php _e('All', 'ybt-packer'); ?></option>
                            <option value="not_received"><?php _e('Not Received', 'ybt-packer'); ?></option>
                            <option value="received"><?php _e('Received', 'ybt-packer'); ?></option>
                            <option value="packing_in_progress"><?php _e('Packing', 'ybt-packer'); ?></option>
                            <option value="packed"><?php _e('Packed', 'ybt-packer'); ?></option>
                            <option value="completed"><?php _e('Completed', 'ybt-packer'); ?></option>
                        </select>
                    </div>
                    <div class="ybt-form-col-small">
                        <label for="username"><?php _e('Username', 'ybt-packer'); ?></label>
                        <input type="text" id="username" name="username" class="form-control" placeholder="<?php _e('Search username', 'ybt-packer'); ?>">
                    </div>
                    <div class="ybt-form-col-small">
                        <label for="tracking"><?php _e('Tracking #', 'ybt-packer'); ?></label>
                        <input type="text" id="tracking" name="tracking" class="form-control" placeholder="<?php _e('Search tracking', 'ybt-packer'); ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?php _e('Search', 'ybt-packer'); ?>
                    </button>
                    <button type="button" class="button button-secondary" id="advanced-search-clear">
                        <?php _e('Clear', 'ybt-packer'); ?>
                    </button>
                    <button type="button" class="button button-secondary" id="export-results">
                        <?php _e('Export Results', 'ybt-packer'); ?>
                    </button>
                </div>
            </form>
        </div>

        <div id="search-results"></div>
    </div>

<!-- JS extracted to admin-page-advanced-search.js and enqueued via wp_enqueue_script -->
    <?php
}

ybt_display_advanced_search_page();

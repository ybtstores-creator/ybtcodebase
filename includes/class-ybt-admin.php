<?php
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Admin {
    public function __construct() {
        add_action('admin_menu', array($this, 'register_menus'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Register Admin Menus - Collapsed into logical groups
     *
     * Previously all 25+ items were flat under one menu.
     * Now grouped into separate top-level menus by function:
     *   YBT Packer (Dashboard)
     *    Parcels  (tracking + packing operations)
     *    Reports  (analytics & insights)
     *    Settings (configuration & maintenance)
     *    Support  (chat & messages)
     *    Invoices
     */
    public function register_menus() {
        // =====================================================================
        // 1. MAIN MENU - DASHBOARD
        // =====================================================================
        add_menu_page(
            '📦 YBT Packer - Dashboard',
            'YBT Packer',
            'manage_options',
            'ybt-packer',
            array($this, 'render_dashboard'),
            'dashicons-box',
            6
        );

        // =====================================================================
        // 2.  PARCELS - Tracking & Packing Operations
        // =====================================================================
        add_menu_page(
            '📦 Parcels — YBT Packer',
            '📦 Parcels',
            'manage_options',
            'ybt-parcels',
            array($this, 'render_add_tracking'),
            'dashicons-archive',
            10
        );

        add_submenu_page(
            'ybt-parcels',
            'Add Tracking',
            '➕ Add Tracking',
            'manage_options',
            'ybt-add-tracking',
            array($this, 'render_add_tracking')
        );

        add_submenu_page(
            'ybt-parcels',
            '📋 Manage Tracking',
            '📋 Manage Tracking',
            'manage_options',
            'ybt-manage-tracking',
            array($this, 'render_manage_tracking')
        );

        add_submenu_page(
            'ybt-parcels',
            '📦 Process Packing',
            '📦 Process Packing',
            'manage_options',
            'ybt-process-packing',
            array($this, 'render_process_packing')
        );

        add_submenu_page(
            'ybt-parcels',
            'Manage Cartons',
            '📦 Cartons',
            'manage_options',
            'ybt-manage-cartons',
            array($this, 'render_manage_cartons')
        );

        add_submenu_page(
            'ybt-parcels',
            'Barcode Scanner',
            '📱 Scanner',
            'manage_options',
            'ybt-barcode-scanner',
            array($this, 'render_barcode_scanner')
        );

        add_submenu_page(
            'ybt-parcels',
            '📥 Bulk Import',
            '📥 Bulk Import',
            'manage_options',
            'ybt-bulk-import',
            array($this, 'render_bulk_import')
        );

        add_submenu_page(
            'ybt-parcels',
            'Advanced Search',
            '🔍 Search',
            'manage_options',
            'ybt-advanced-search',
            array($this, 'render_advanced_search')
        );

        // =====================================================================
        // 3.  REPORTS - Analytics & Insights
        // =====================================================================
        add_menu_page(
            '📊 Reports — YBT Packer',
            '📊 Reports',
            'manage_options',
            'ybt-reports',
            array($this, 'render_analytics'),
            'dashicons-chart-area',
            12
        );

        add_submenu_page(
            'ybt-reports',
            '📊 Analytics',
            '📊 Analytics',
            'manage_options',
            'ybt-analytics',
            array($this, 'render_analytics')
        );

        add_submenu_page(
            'ybt-reports',
            '🎯 Smart Dashboard',
            '🎯 Smart Dashboard',
            'manage_options',
            'ybt-smart-dashboard',
            array($this, 'render_smart_dashboard')
        );

        add_submenu_page(
            'ybt-reports',
            '👥 User Summary',
            '👥 User Summary',
            'manage_options',
            'ybt-user-summary',
            array($this, 'render_user_summary')
        );

        add_submenu_page(
            'ybt-reports',
            '📝 Activity Log',
            '📝 Activity Log',
            'manage_options',
            'ybt-activity-log',
            array($this, 'render_activity_log')
        );

        // =====================================================================
        // 4.  SETTINGS - Configuration & Maintenance
        // =====================================================================
        add_menu_page(
            '⚙️ Settings — YBT Packer',
            '⚙️ Settings',
            'manage_options',
            'ybt-settings-group',
            array($this, 'render_settings_page'),
            'dashicons-admin-settings',
            14
        );

        add_submenu_page(
            'ybt-settings-group',
            'General Settings',
            '⚙️ General',
            'manage_options',
            'ybt-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Warehouse Settings',
            '🏭 Warehouse',
            'manage_options',
            'ybt-warehouse-settings',
            array($this, 'render_warehouse_settings')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Payment Settings',
            '💳 Payments',
            'manage_options',
            'ybt-payment-settings',
            array($this, 'render_payment_settings')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Payment Evidence',
            '💰 Evidence',
            'manage_options',
            'ybt-payment-evidence',
            array($this, 'render_payment_evidence')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Email Settings',
            '✉️ Email',
            'manage_options',
            'ybt-email-settings',
            array($this, 'render_email_settings')
        );

        add_submenu_page(
            'ybt-settings-group',
            '🔒 Security',
            '🔒 Security',
            'manage_options',
            'ybt-security',
            array($this, 'render_security_page')
        );

        add_submenu_page(
            'ybt-settings-group',
            '🛠️ System Tools',
            '🛠️ System Tools',
            'manage_options',
            'ybt-tools',
            array($this, 'render_tools_page')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Theme Settings',
            '🎨 Theme',
            'manage_options',
            'ybt-theme',
            array($this, 'render_theme_page')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Site Export',
            '📤 Export',
            'manage_options',
            'ybt-site-export',
            array($this, 'render_site_export')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Site Import',
            '📥 Import',
            'manage_options',
            'ybt-site-import',
            array($this, 'render_site_import')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Reset Data',
            '⚠️ Reset',
            'manage_options',
            'ybt-reset-data',
            array($this, 'render_reset_data')
        );

        add_submenu_page(
            'ybt-settings-group',
            'Free Up Storage',
            '🧹 Storage',
            'manage_options',
            'ybt-storage-cleanup',
            array($this, 'render_storage_cleanup')
        );

        add_submenu_page(
            'ybt-settings-group',
            '📱 App Updates',
            '📱 App Updates',
            'manage_options',
            'ybt-app-updates',
            array($this, 'render_app_updates')
        );

        // =====================================================================
        // 5.  SUPPORT - Chat & Messages
        // =====================================================================
        add_menu_page(
            '💬 Support — YBT Packer',
            '💬 Support',
            'manage_options',
            'ybt-support',
            array($this, 'render_chat_page'),
            'dashicons-format-chat',
            16
        );

        add_submenu_page(
            'ybt-support',
            '💬 Chat',
            '💬 Chat',
            'manage_options',
            'ybt-chat',
            array($this, 'render_chat_page')
        );

        add_submenu_page(
            'ybt-support',
            '📧 Messages',
            '📧 Messages',
            'manage_options',
            'ybt-messages',
            array($this, 'render_messages_page')
        );

        // =====================================================================
        // 6.  INVOICES
        // =====================================================================
        add_menu_page(
            '🧾 Invoices — YBT Packer',
            '🧾 Invoices',
            'manage_options',
            'ybt-invoices',
            array($this, 'render_invoices'),
            'dashicons-media-spreadsheet',
            18
        );
    }


    /**
     * Enqueue Admin Styles and Scripts
     */
    public function enqueue_admin_assets($hook) {
        // Only load on YBT admin pages
        // Main menu hook: toplevel_page_ybt-packer
        // Submenu hooks: ybt-packer_page_{submenu_slug}
        $is_ybt_page = (
            strpos($hook, 'ybt-') !== false ||
            strpos($hook, 'toplevel_page_ybt') !== false ||
            strpos($hook, 'ybt-packer_page') !== false
        );

        if (!$is_ybt_page) {
            return;
        }

        // Additional security: Check user capability
        if (!current_user_can('manage_options')) {
            return;
        }

        // 1. Shared Frameworks/Fonts (CDNs)
        wp_enqueue_style('ybt-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css', array(), '5.3.2');
        wp_enqueue_script('ybt-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', array('jquery'), '5.3.2', true);
        wp_enqueue_style('ybt-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css', array(), '6.4.2');
        // 2. Core Plugin Assets
        // Shared design tokens (must load first)
        $tokens_css_path = YBT_PLUGIN_PATH . 'assets/css/ybt-tokens.css';
        $tokens_ver = file_exists($tokens_css_path) ? YBT_VERSION . '.' . filemtime($tokens_css_path) : YBT_VERSION;
        wp_enqueue_style('ybt-tokens', YBT_PLUGIN_URL . 'assets/css/ybt-tokens.css', array(), $tokens_ver);

        // Google Fonts - Inter (combined weight range) — registered once; admin.css depends on it
        if (!wp_style_is('ybt-google-fonts', 'registered')) {
            wp_register_style('ybt-google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap', array(), null);
        }
        wp_enqueue_style('ybt-google-fonts');

        // Admin consolidated styles (tokens must load first)
        $admin_css_path = YBT_PLUGIN_PATH . 'assets/css/admin.css';
        $admin_css_ver = file_exists($admin_css_path) ? YBT_VERSION . '.' . filemtime($admin_css_path) : YBT_VERSION;
        wp_enqueue_style('ybt-admin-styles', YBT_PLUGIN_URL . 'assets/css/admin.css', array('ybt-tokens', 'ybt-google-fonts'), $admin_css_ver);

        // ── Core JS bundle (C26: 8 individual → 1 bundle) ──
        // In debug mode, load individual files for easier debugging.
        // In production, load the single optimized bundle (69 KB minified).
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Debug: load individual files for easier debugging
            $components_path = YBT_PLUGIN_PATH . 'assets/js/ybt-components.js';
            $admin_script_path = YBT_PLUGIN_PATH . 'assets/admin-script.js';
            $modern_path = YBT_PLUGIN_PATH . 'assets/js/admin-modern.js';
            $auto_path = YBT_PLUGIN_PATH . 'assets/js/admin-automation.js';
            $theme_sw_path = YBT_PLUGIN_PATH . 'assets/js/admin-theme-switcher.js';
            $ui_path = YBT_PLUGIN_PATH . 'assets/js/admin-ui-enhancements.js';
            $shell_js_path = YBT_PLUGIN_PATH . 'assets/js/admin-shell.js';
            $events_js_path = YBT_PLUGIN_PATH . 'assets/js/admin-events.js';

            wp_enqueue_script('ybt-components', YBT_PLUGIN_URL . 'assets/js/ybt-components.js', array('jquery'), file_exists($components_path) ? YBT_VERSION . '.' . filemtime($components_path) : YBT_VERSION, true);
            wp_enqueue_script('ybt-admin-modern', YBT_PLUGIN_URL . 'assets/js/admin-modern.js', array('jquery'), file_exists($modern_path) ? YBT_VERSION . '.' . filemtime($modern_path) : YBT_VERSION, true);
            wp_enqueue_script('ybt-admin-automation', YBT_PLUGIN_URL . 'assets/js/admin-automation.js', array('jquery', 'ybt-admin-modern'), file_exists($auto_path) ? YBT_VERSION . '.' . filemtime($auto_path) : YBT_VERSION, true);
            wp_enqueue_script('ybt-admin-theme-switcher', YBT_PLUGIN_URL . 'assets/js/admin-theme-switcher.js', array('jquery', 'ybt-admin-automation'), file_exists($theme_sw_path) ? YBT_VERSION . '.' . filemtime($theme_sw_path) : YBT_VERSION, true);
            wp_enqueue_script('ybt-admin-ui-enhancements', YBT_PLUGIN_URL . 'assets/js/admin-ui-enhancements.js', array('jquery', 'ybt-admin-automation'), file_exists($ui_path) ? YBT_VERSION . '.' . filemtime($ui_path) : YBT_VERSION, true);
            wp_enqueue_script('ybt-admin-shell', YBT_PLUGIN_URL . 'assets/js/admin-shell.js', array('jquery'), file_exists($shell_js_path) ? YBT_VERSION . '.' . filemtime($shell_js_path) : YBT_VERSION, true);
            if (file_exists($events_js_path)) {
                wp_enqueue_script('ybt-admin-events', YBT_PLUGIN_URL . 'assets/js/admin-events.js', array('jquery'), YBT_VERSION . '.' . filemtime($events_js_path), true);
            }
            wp_enqueue_script('ybt-admin-script', YBT_PLUGIN_URL . 'assets/admin-script.js', array('jquery', 'ybt-components'), file_exists($admin_script_path) ? YBT_VERSION . '.' . filemtime($admin_script_path) : YBT_VERSION, true);
        } else {
            // Production: single optimized core bundle (all 8 scripts in one request)
            $core_path = YBT_PLUGIN_PATH . 'assets/ybt-admin-core.min.js';
            wp_enqueue_script('ybt-admin-core', YBT_PLUGIN_URL . 'assets/ybt-admin-core.min.js', array('jquery'), file_exists($core_path) ? YBT_VERSION . '.' . filemtime($core_path) : YBT_VERSION, true);
        }

        // Theme system: dark mode, accent colors, glass effects
        $themes_css_path = YBT_PLUGIN_PATH . 'assets/css/ybt-themes.css';
        wp_enqueue_style('ybt-themes', YBT_PLUGIN_URL . 'assets/css/ybt-themes.css', array('ybt-tokens'), file_exists($themes_css_path) ? YBT_VERSION . '.' . filemtime($themes_css_path) : YBT_VERSION);

        // Next-generation admin shell CSS + chart library (always loaded)
        $shell_css_path = YBT_PLUGIN_PATH . 'assets/css/admin-shell.css';
        wp_enqueue_style('ybt-admin-shell', YBT_PLUGIN_URL . 'assets/css/admin-shell.css', array('ybt-admin-styles', 'ybt-tokens', 'ybt-themes'), file_exists($shell_css_path) ? YBT_VERSION . '.' . filemtime($shell_css_path) : YBT_VERSION);
        wp_enqueue_script('ybt-chart', YBT_PLUGIN_URL . 'assets/vendor/chart.umd.min.js', array('jquery'), YBT_VERSION, true);

        // Localize the admin shell with navigation config, URLs, and nonce.
        // In production the core bundle registers 'ybt-admin-core' as the shell script handle.
        $shell_handle = (defined('WP_DEBUG') && WP_DEBUG) ? 'ybt-admin-shell' : 'ybt-admin-core';

        // Define script handle early so page-specific scripts can declare it as dependency
        $script_handle = (defined('WP_DEBUG') && WP_DEBUG) ? 'ybt-admin-script' : 'ybt-admin-core';

        // Localize the admin shell with navigation config, URLs, and nonce.
        $admin_base = admin_url('admin.php');
        // Load user theme preferences from user meta (fallback for new browsers)
        $user_id = get_current_user_id();
        $saved_theme_mode   = $user_id ? get_user_meta($user_id, 'ybt_theme_mode', true) : '';
        $saved_theme_accent = $user_id ? get_user_meta($user_id, 'ybt_theme_accent', true) : '';

        wp_localize_script($shell_handle, 'ybt_admin_shell', array(
            'adminUrl'  => $admin_base,
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('ybt_admin_nonce'),
            'version'   => YBT_VERSION,
            'theme'     => array(
                'mode'   => $saved_theme_mode ?: 'system',
                'accent' => $saved_theme_accent ?: 'teal',
            ),
            'nav'       => array(
                array(
                    'title' => 'Overview',
                    'items' => array(
                        array('title' => 'Dashboard',      'url' => $admin_base . '?page=ybt-packer',             'icon' => 'dashboard'),
                    ),
                ),
                array(
                    'title' => '📦 Parcels',
                    'items' => array(
                        array('title' => 'Add Tracking',     'url' => $admin_base . '?page=ybt-add-tracking',      'icon' => 'add-circle'),
                        array('title' => '📋 Manage Tracking',  'url' => $admin_base . '?page=ybt-manage-tracking',   'icon' => 'list-checks'),
                        array('title' => '📦 Process Packing',  'url' => $admin_base . '?page=ybt-process-packing',   'icon' => 'box'),
                        array('title' => '📦 Cartons',          'url' => $admin_base . '?page=ybt-manage-cartons',     'icon' => 'boxes-stacked'),
                        array('title' => '📱 Scanner',          'url' => $admin_base . '?page=ybt-barcode-scanner',    'icon' => 'barcode'),
                        array('title' => '📥 Bulk Import',      'url' => $admin_base . '?page=ybt-bulk-import',       'icon' => 'file-import'),
                        array('title' => '🔍 Search',           'url' => $admin_base . '?page=ybt-advanced-search',   'icon' => 'search'),
                    ),
                ),
                array(
                    'title' => '📊 Reports',
                    'items' => array(
                        array('title' => '📊 Analytics',        'url' => $admin_base . '?page=ybt-analytics',         'icon' => 'chart-bar'),
                        array('title' => '🎯 Smart Dashboard',  'url' => $admin_base . '?page=ybt-smart-dashboard',   'icon' => 'bullseye'),
                        array('title' => '👥 User Summary',     'url' => $admin_base . '?page=ybt-user-summary',     'icon' => 'users'),
                        array('title' => '📝 Activity Log',     'url' => $admin_base . '?page=ybt-activity-log',      'icon' => 'clock-rotate-left'),
                    ),
                ),
                array(
                    'title' => '⚙️ Settings',
                    'items' => array(
                        array('title' => '⚙️ General',          'url' => $admin_base . '?page=ybt-settings',          'icon' => 'gear'),
                        array('title' => '🏭 Warehouse',        'url' => $admin_base . '?page=ybt-warehouse-settings','icon' => 'warehouse'),
                        array('title' => '💳 Payments',         'url' => $admin_base . '?page=ybt-payment-settings',  'icon' => 'credit-card'),
                        array('title' => '💰 Evidence',         'url' => $admin_base . '?page=ybt-payment-evidence',  'icon' => 'receipt'),
                        array('title' => '✉️ Email',            'url' => $admin_base . '?page=ybt-email-settings',    'icon' => 'envelope'),
                        array('title' => '🔒 Security',         'url' => $admin_base . '?page=ybt-security',          'icon' => 'shield-halved'),
                        array('title' => '🛠️ System Tools',     'url' => $admin_base . '?page=ybt-tools',             'icon' => 'wrench'),
                        array('title' => '🎨 Theme',            'url' => $admin_base . '?page=ybt-theme',             'icon' => 'palette'),
                        array('title' => '📤 Export',           'url' => $admin_base . '?page=ybt-site-export',       'icon' => 'file-export'),
                        array('title' => '📥 Import',           'url' => $admin_base . '?page=ybt-site-import',       'icon' => 'file-import'),
                        array('title' => '⚠️ Reset',            'url' => $admin_base . '?page=ybt-reset-data',        'icon' => 'triangle-exclamation'),
                        array('title' => '📱 App Updates',      'url' => $admin_base . '?page=ybt-app-updates',       'icon' => 'mobile-screen-button'),
                    ),
                ),
                array(
                    'title' => '💬 Support',
                    'items' => array(
                        array('title' => '💬 Chat',             'url' => $admin_base . '?page=ybt-chat',              'icon' => 'comment-dots'),
                        array('title' => '📧 Messages',         'url' => $admin_base . '?page=ybt-messages',          'icon' => 'inbox'),
                    ),
                ),
                array(
                    'title' => 'Invoicing',
                    'items' => array(
                        array('title' => '🧾 Invoices',         'url' => $admin_base . '?page=ybt-invoices',          'icon' => 'file-invoice'),
                    ),
                ),
            ),
        ));

        // Page-specific assets for Process Packing
        if (strpos($hook, 'ybt-process-packing') !== false) {
            wp_enqueue_style('ybt-admin-packing', YBT_PLUGIN_URL . 'assets/css/admin-packing.css', array(), YBT_VERSION);
            if (defined('WP_DEBUG') && WP_DEBUG) {
                wp_enqueue_script('ybt-admin-packing', YBT_PLUGIN_URL . 'assets/js/admin-packing.js', array('jquery'), YBT_VERSION, true);
            }
        }

        // Page-specific assets for Tracking Management
        if (strpos($hook, 'ybt-manage-tracking') !== false) {
            $tracking_css_path = YBT_PLUGIN_PATH . 'assets/css/admin-tracking.css';
            wp_enqueue_style('ybt-admin-tracking', YBT_PLUGIN_URL . 'assets/css/admin-tracking.css', array('ybt-admin-styles'), file_exists($tracking_css_path) ? YBT_VERSION . '.' . filemtime($tracking_css_path) : YBT_VERSION);
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $tracking_js_path = YBT_PLUGIN_PATH . 'assets/js/admin-tracking.js';
                wp_enqueue_script('ybt-admin-tracking', YBT_PLUGIN_URL . 'assets/js/admin-tracking.js', array('jquery', $script_handle), file_exists($tracking_js_path) ? YBT_VERSION . '.' . filemtime($tracking_js_path) : YBT_VERSION, true);
            }
        }

        // ── Page-specific JS (C26: in production, load from pages bundle) ──
        // In debug mode, load individual files. In production, load the single
        // pages bundle (91 KB minified) which contains all 25 page scripts.
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $page_scripts = array(
                'ybt-settings'              => 'admin-page-settings.js',
                'ybt-security'              => 'admin-page-security.js',
                'ybt-tools'                 => 'admin-page-tools.js',
                'ybt-site-export'           => 'admin-page-export.js',
                'ybt-site-import'           => 'admin-page-import.js',
                'ybt-reset-data'            => 'admin-page-reset.js',
                'ybt-storage-cleanup'       => 'admin-page-storage-cleanup.js',
                'ybt-email-settings'        => 'admin-page-email-settings.js',
                'ybt-payment-settings'      => 'admin-page-payment-settings.js',
                'ybt-packer'                => 'admin-page-dashboard.js',
                'ybt-add-tracking'          => 'admin-page-add-tracking.js',
                'ybt-barcode-scanner'       => 'admin-page-barcode-scanner.js',
                'ybt-bulk-import'           => 'admin-page-bulk-import.js',
                'ybt-chat'                  => 'admin-page-chat.js',
                'ybt-invoices'              => 'admin-page-invoices.js',
                'ybt-manage-cartons'        => 'admin-page-manage-cartons.js',
                'ybt-smart-dashboard'       => 'admin-page-smart-dashboard.js',
                'ybt-app-updates'           => 'admin-page-app-updates.js',
                'ybt-messages'              => 'admin-page-messages.js',
                'ybt-user-summary'          => 'admin-page-user-summary.js',
                'ybt-warehouse-settings'    => 'admin-page-warehouse-settings.js',
                'ybt-advanced-search'       => 'admin-page-advanced-search.js',
                'ybt-analytics'             => 'admin-page-analytics.js',
                'ybt-payment-evidence'      => 'admin-page-payment-evidence.js',
            );
            foreach ($page_scripts as $slug => $file) {
                if (strpos($hook, $slug) !== false) {
                    $js_path = YBT_PLUGIN_PATH . 'assets/js/' . $file;
                    if (file_exists($js_path)) {
                        $handle = 'ybt-page-' . str_replace(array('admin-', '.js'), '', $file);
                        wp_enqueue_script($handle, YBT_PLUGIN_URL . 'assets/js/' . $file, array('jquery', $script_handle), YBT_VERSION . '.' . filemtime($js_path), true);
                    }
                }
            }
        } else {
            // Production: single pages bundle (all 25 scripts in one request)
            // Only load on pages that actually use page-specific scripts
            $needs_pages_bundle = false;
            $page_slugs = array(
                'ybt-settings', 'ybt-security', 'ybt-tools', 'ybt-site-export',
                'ybt-site-import', 'ybt-reset-data', 'ybt-email-settings',
                'ybt-payment-settings', 'ybt-packer', 'ybt-add-tracking',
                'ybt-barcode-scanner', 'ybt-bulk-import', 'ybt-chat',
                'ybt-invoices', 'ybt-manage-cartons', 'ybt-smart-dashboard',
                'ybt-app-updates', 'ybt-messages', 'ybt-user-summary',
                'ybt-warehouse-settings', 'ybt-advanced-search', 'ybt-analytics',
                'ybt-payment-evidence', 'ybt-process-packing', 'ybt-manage-tracking',
            );
            foreach ($page_slugs as $slug) {
                if (strpos($hook, $slug) !== false) {
                    $needs_pages_bundle = true;
                    break;
                }
            }
            if ($needs_pages_bundle) {
                $pages_path = YBT_PLUGIN_PATH . 'assets/ybt-admin-pages.min.js';
                wp_enqueue_script('ybt-admin-pages', YBT_PLUGIN_URL . 'assets/ybt-admin-pages.min.js', array('jquery', $script_handle), file_exists($pages_path) ? YBT_VERSION . '.' . filemtime($pages_path) : YBT_VERSION, true);
            }
        }

        // ── Storage Cleanup page: enqueue its dedicated script independently.
        // It is NOT part of the prebuilt ybt-admin-pages.min.js bundle, so load
        // the individual file directly in both debug and production modes. ──
        if (strpos($hook, 'ybt-storage-cleanup') !== false) {
            $cleanup_js = YBT_PLUGIN_PATH . 'assets/js/admin-page-storage-cleanup.js';
            if (file_exists($cleanup_js)) {
                wp_enqueue_script(
                    'ybt-admin-storage-cleanup',
                    YBT_PLUGIN_URL . 'assets/js/admin-page-storage-cleanup.js',
                    array('jquery', $script_handle),
                    YBT_VERSION . '.' . filemtime($cleanup_js),
                    true
                );
            }
        }

        // Ensure jQuery is loaded
        wp_enqueue_script('jquery');

        // Enhanced admin localization with version and strings ($script_handle defined above)
        wp_localize_script($script_handle, 'ybt_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ybt_admin_nonce'),
            'rest_url' => rest_url('ybt-admin/v1/tracking/cleanup-images'),
            'rest_nonce' => wp_create_nonce('wp_rest'),
            'version'  => YBT_VERSION,
            'manageTrackingUrl' => admin_url('admin.php?page=ybt-manage-tracking'),
            'strings'  => array(
                'confirm_delete' => __('Are you sure you want to delete this item?', 'ybt-packer'),
                'processing'     => __('Processing...', 'ybt-packer'),
                'error'          => __('An error occurred. Please try again.', 'ybt-packer'),
                'success'        => __('Operation completed successfully.', 'ybt-packer'),
                'confirm_mark_packed' => __('Mark as Packed?', 'ybt-packer'),
                'saving'         => __('Saving...', 'ybt-packer'),
                'updating'       => __('Updating...', 'ybt-packer'),
                'uploading'      => __('Uploading...', 'ybt-packer'),
                'select_items_first' => __('Select items first.', 'ybt-packer'),
                'confirm_bulk_complete' => __('Mark checked items as Completed?', 'ybt-packer'),
                'no_items_selected' => __('No items selected.', 'ybt-packer'),
                'confirm_clear_selections' => __('Clear all selections?', 'ybt-packer'),
                'loading'        => __('Loading...', 'ybt-packer'),
                'carton'         => __('Carton', 'ybt-packer'),
                'weight_kg'      => __('Weight (KG)', 'ybt-packer'),
                'amount'         => __('Amount', 'ybt-packer'),
                'currency'       => __('Currency', 'ybt-packer'),
                'images'         => __('Images', 'ybt-packer'),
                'no_images'      => __('No images.', 'ybt-packer'),
                'download'       => __('Download', 'ybt-packer'),
                'cost'           => __('Cost', 'ybt-packer'),
                // Invoice strings
                'shipping_address' => __('Shipping Address', 'ybt-packer'),
                'tracking_numbers_label' => __('Tracking Numbers:', 'ybt-packer'),
                'carton_breakdown' => __('Carton Breakdown:', 'ybt-packer'),
                'carton_label'    => __('Carton', 'ybt-packer'),
                'weight_label'    => __('Weight', 'ybt-packer'),
                'amount_label'    => __('Amount', 'ybt-packer'),
                'print'           => __('Print', 'ybt-packer'),
                'email'           => __('Email', 'ybt-packer'),
                'regenerate'      => __('Regenerate', 'ybt-packer'),
            )
        ));

        // Backward-compat: also localize ybt_ajax for scripts that reference it
        wp_localize_script($script_handle, 'ybt_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ybt_admin_nonce'),
        ));

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[YBT Admin] Assets loaded successfully for page: ' . $hook);
        }
    }

    /**
     * Load template with error handling
     */
    private function load_template($template_file, $fallback_message = '') {
        // SECURITY FIX (AUDIT-M5): Use basename() to prevent directory traversal.
        // Even though $template_file is currently hardcoded in callers, stripping
        // directory components ensures a future refactor cannot introduce path traversal.
        $template_file = basename($template_file);
        $template_path = YBT_PLUGIN_PATH . 'templates/' . $template_file;

        if (file_exists($template_path)) {
            // Wrap content with modern UI container
            echo '<div class="ybt-admin-wrapper">';
            include $template_path;
            echo '</div>';
            return true;
        }

        // Show error
        $message = $fallback_message ?: 'Template not found: ' . $template_file;
        echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html($message) . '</p></div></div>';
        return false;
    }

    /**
     * Render page header with glassmorphism UI
     */
    public static function render_page_header($title, $icon = 'fa-cube', $actions = '') {
        ?>
        <div class="ybt-page-header ybt-d-flex ybt-items-center ybt-justify-between ybt-mb-6">
            <div class="ybt-d-flex ybt-items-center ybt-gap-4">
                <div class="ybt-page-icon">
                    <i class="fas <?php echo esc_attr($icon); ?>"></i>
                </div>
                <div>
                    <h1 class="ybt-page-title"><?php echo esc_html($title); ?></h1>
                </div>
            </div>
            <?php if ($actions): ?>
            <div class="ybt-page-actions">
                <?php echo wp_kses_post($actions); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render stat card (for dashboard)
     */
    public static function render_stat_card($icon, $label, $value, $trend = '', $color = 'primary') {
        $colors = array(
            'primary' => array('bg' => '#EFF6FF', 'icon' => '#3B82F6'),
            'success' => array('bg' => '#D1FAE5', 'icon' => '#10B981'),
            'warning' => array('bg' => '#FEF3C7', 'icon' => '#F59E0B'),
            'danger' => array('bg' => '#FEE2E2', 'icon' => '#EF4444'),
            'info' => array('bg' => '#CFFAFE', 'icon' => '#06B6D4'),
        );
        $c = $colors[$color] ?: $colors['primary'];
        ?>
        <div class="ybt-stat-card">
            <div class="ybt-stat-icon" style="background: <?php echo $c['bg']; ?>; color: <?php echo $c['icon']; ?>;">
                <i class="fas <?php echo esc_attr($icon); ?>"></i>
            </div>
            <div class="ybt-stat-content">
                <div class="ybt-stat-label"><?php echo esc_html($label); ?></div>
                <div class="ybt-stat-value"><?php echo esc_html($value); ?></div>
                <?php if ($trend): ?>
                <div class="ybt-stat-trend <?php echo strpos($trend, '+') !== false ? 'up' : 'down'; ?>">
                    <?php echo esc_html($trend); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render modern card
     */
    public static function render_card($title, $icon = '', $content = '', $footer = '') {
        ?>
        <div class="ybt-card">
            <?php if ($title): ?>
            <div class="ybt-card-header">
                <h3 class="ybt-card-title">
                    <?php if ($icon): ?><i class="fas <?php echo esc_attr($icon); ?>"></i><?php endif; ?>
                    <?php echo esc_html($title); ?>
                </h3>
            </div>
            <?php endif; ?>
            <div class="ybt-card-body">
                <?php echo wp_kses_post($content); ?>
            </div>
            <?php if ($footer): ?>
            <div class="ybt-card-footer">
                <?php echo wp_kses_post($footer); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    // =========================================================================
    // C19: Declarative page→template mapping + __call magic method
    // =========================================================================

    /**
     * Page slug → template filename mapping.
     * Replaces 25 identical render_* methods with a single declarative array.
     *
     * @since 3.8
     */
    private const PAGE_TEMPLATES = [
        'dashboard'           => 'admin-dashboard.php',
        'add_tracking'        => 'admin-add-tracking.php',
        'manage_tracking'     => 'admin-manage-tracking.php',
        'process_packing'     => 'admin-process-packing.php',
        'manage_cartons'      => 'admin-manage-cartons.php',
        'chat'                => 'admin-chat.php',
        'messages'            => 'admin-messages.php',
        'warehouse_settings'  => 'admin-warehouse-settings.php',
        'payment_settings'    => 'admin-payment-settings.php',
        'tools'               => 'admin-tools.php',
        'settings'            => 'admin-settings.php',
        'user_summary'        => 'admin-user-summary.php',
        'payment_evidence'    => 'admin-payment-evidence.php',
        'activity_log'        => 'admin-activity-log.php',
        'analytics'           => 'admin-analytics.php',
        'security'            => 'admin-security.php',
        'bulk_import'         => 'admin-bulk-import.php',
        'site_export'         => 'admin-site-export.php',
        'site_import'         => 'admin-site-import.php',
        'email_settings'      => 'admin-email-settings.php',
        'reset_data'          => 'admin-reset-data.php',
        'storage_cleanup'      => 'admin-storage-cleanup.php',
        'advanced_search'     => 'admin-advanced-search.php',
        'barcode_scanner'     => 'admin-barcode-scanner.php',
        'smart_dashboard'     => 'admin-smart-dashboard.php',
        'app_updates'         => 'admin-app-updates.php',
        'invoices'            => 'admin-invoices.php',
    ];

    /**
     * Magic method: render_{page}() calls guarded_render() with the mapped template.
     *
     * @param string $method
     * @param array  $args
     */
    public function __call(string $method, array $args) {
        if (str_starts_with($method, 'render_')) {
            $page = substr($method, 7);
            if (isset(self::PAGE_TEMPLATES[$page])) {
                $fallback = self::PAGE_TEMPLATES[$page] . ' not found.';
                return $this->guarded_render(self::PAGE_TEMPLATES[$page], $fallback);
            }
        }
        throw new \BadMethodCallException("Unknown method: {$method}");
    }

    /**
     * Guarded template render — capability check + load_template.
     *
     * @param string $template_file
     * @param string $fallback_message
     * @return bool
     */
    private function guarded_render(string $template_file, string $fallback_message = ''): bool {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'ybt-packer'));
        }
        return $this->load_template($template_file, $fallback_message);
    }

    /**
     * Render Theme Settings page
     */
    public function render_theme_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'ybt-packer'));
        }
        ?>
        <div class="wrap ybt-admin-wrapper ybt-admin-container" style="max-width:800px;margin:20px auto;">
            <?php self::render_page_header('Theme Settings', 'fa-palette'); ?>

            <div class="ybt-glass-card" style="padding:32px;">
                <div class="ybt-flex-between ybt-mb-lg">
                    <div>
                        <h3 style="margin:0;color:var(--ybt-text-primary);">🎨 Customize Appearance</h3>
                        <p style="color:var(--ybt-text-secondary);margin:4px 0 0 0;">Choose your theme mode and accent color. Changes apply instantly.</p>
                    </div>
                    <div class="ybt-flex ybt-flex-gap-sm">
                        <button class="ybt-btn ybt-btn-primary" id="ybt-theme-customizer-btn-page">
                            <i class="fas fa-palette"></i> Open Customizer
                        </button>
                    </div>
                </div>

                <div class="ybt-grid-2" style="margin-top:24px;">
                    <!-- Theme Mode Card -->
                    <div class="ybt-card" style="padding:20px;">
                        <h4 style="margin:0 0 12px 0;color:var(--ybt-text-primary);">🌗 Theme Mode</h4>
                        <div class="ybt-theme-cz-radio-group">
                            <label class="ybt-theme-cz-radio" id="ybt-theme-label-light">
                                <input type="radio" name="ybt_theme_mode_page" value="light"> ☀️ Light
                            </label>
                            <label class="ybt-theme-cz-radio" id="ybt-theme-label-dark">
                                <input type="radio" name="ybt_theme_mode_page" value="dark"> 🌙 Dark
                            </label>
                            <label class="ybt-theme-cz-radio" id="ybt-theme-label-system">
                                <input type="radio" name="ybt_theme_mode_page" value="system"> 💻 System
                            </label>
                        </div>
                    </div>

                    <!-- Accent Color Card -->
                    <div class="ybt-card" style="padding:20px;">
                        <h4 style="margin:0 0 12px 0;color:var(--ybt-text-primary);">🎨 Accent Color</h4>
                        <div class="ybt-theme-cz-swatches">
                            <button class="ybt-accent-swatch" data-accent="teal"    style="--swatch:#0B7A70;"></button>
                            <button class="ybt-accent-swatch" data-accent="blue"    style="--swatch:#2563EB;"></button>
                            <button class="ybt-accent-swatch" data-accent="purple"  style="--swatch:#7C3AED;"></button>
                            <button class="ybt-accent-swatch" data-accent="pink"    style="--swatch:#DB2777;"></button>
                            <button class="ybt-accent-swatch" data-accent="amber"   style="--swatch:#D97706;"></button>
                            <button class="ybt-accent-swatch" data-accent="emerald" style="--swatch:#059669;"></button>
                            <button class="ybt-accent-swatch" data-accent="rose"    style="--swatch:#E11D48;"></button>
                            <button class="ybt-accent-swatch" data-accent="indigo"  style="--swatch:#4F46E5;"></button>
                        </div>
                    </div>
                </div>

                <!-- Live Preview -->
                <div class="ybt-card" style="padding:20px;margin-top:24px;">
                    <h4 style="margin:0 0 16px 0;color:var(--ybt-text-primary);">👁️ Live Preview</h4>
                    <div class="ybt-theme-cz-preview">
                        <div class="ybt-cz-preview-card">
                            <div class="ybt-cz-preview-header">📦 Sample Packing Card</div>
                            <div class="ybt-cz-preview-body">
                                <span class="ybt-cz-badge">Received</span>
                                <span style="color:var(--ybt-text-secondary);font-size:13px;">Parcel #YBT-2024-001</span>
                                <button class="ybt-cz-btn" style="margin-left:auto;">View Details</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
        jQuery(function($) {
            // Sync page buttons with the global theme state
            function syncPageUI() {
                var mode = 'system';
                var accent = 'teal';

                // Read current state from body classes
                if ($('body').hasClass('ybt-theme-dark')) mode = 'dark';
                else if ($('body').hasClass('ybt-theme-light')) mode = 'light';

                $('[name="ybt_theme_mode_page"]').each(function() {
                    $(this).prop('checked', $(this).val() === mode);
                });

                $('.ybt-accent-swatch').each(function() {
                    var id = $(this).data('accent');
                    $(this).toggleClass('active', $('body').hasClass('ybt-accent-' + id));
                });
            }

            syncPageUI();

            // Forward clicks to the global customizer
            $(document).on('change', '[name="ybt_theme_mode_page"]', function() {
                $('#ybt-theme-customizer-btn').trigger('click');
                // Also update the main customizer radios
                $('#ybt-mode-' + $(this).val()).prop('checked', true).trigger('change');
            });

            $(document).on('click', '.ybt-accent-swatch', function() {
                // Click triggers the global handler automatically
            });

            $('#ybt-theme-customizer-btn-page').on('click', function(e) {
                e.preventDefault();
                $('#ybt-theme-customizer-btn').trigger('click');
            });

            // Listen for theme changes and sync
            $(document).on('ybt:themeChange', function() {
                syncPageUI();
            });
        });
        </script>
        <?php
    }
}



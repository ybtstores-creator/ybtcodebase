<?php
/**
 * YBT Packer Service Core Class - FIXED VERSION
 * Handles plugin initialization with proper architecture
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_Core {
    private static $instance = null;
    private $services = array();
    private $version = '3.4';
    private $db_version = '3.4';

    /**
     * YBT page slugs — shared across redirect, body-class, admin-bar, and CSS logic.
	 * DRY: previously duplicated in 4+ methods.
	 */
    const YBT_PAGES = array(
		'dashboard', 'add-tracking', 'not-received', 'received',
		'packing-in-progress', 'packed', 'completed', 'profile',
		'support', 'anonymous',
	);

	/** Pages accessible without login */
	const PUBLIC_PAGES = array( 'login', 'register', 'anonymous', 'home' );

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get a service instance (Simple Dependency Injection)
     */
    public function get($service) {
        if (!isset($this->services[$service])) {
            switch ($service) {
                case 'db':
                    $this->services[$service] = new YBT_Database();
                    break;
                case 'cache':
                    $this->services[$service] = YBT_Cache::getInstance();
                    break;
                case 'memory':
                    $this->services[$service] = YBT_Memory_Manager::getInstance();
                    break;
            }
        }
        return $this->services[$service] ?? null;
    }

    private function __construct() {
        // Register hooks that don't require plugin file path
        add_action('init', array($this, 'init'));

        // Version-based upgrade handler (Run immediately)
        $this->check_version_upgrade();
    }

    /**
     * Initialize plugin components
     */
    public function init() {
        // Load text domain early for translations
        load_plugin_textdomain('ybt-packer', false, dirname(YBT_PLUGIN_BASENAME) . '/languages');



        // Template redirects (authentication checks)
        add_action('template_redirect', array($this, 'handle_authentication_redirects'), 5);

        // Hide admin bar on YBT pages
        add_action('wp', array($this, 'conditionally_hide_admin_bar'));

        // Shortcodes initialization
        if (class_exists('YBT_Shortcodes')) {
            YBT_Shortcodes::init();
        }

        // NOTE: ybt_init_security() is NOT called here because it is already hooked
        // on 'init' in the main plugin file (ybt-packer-service.php). Calling it again
        // here would register duplicate hooks: duplicate security headers, duplicate
        // rate-limit AJAX handlers, and duplicate plugin action links.

        // User management hooks
        add_action('user_register', array($this, 'assign_custom_user_id'));
        add_action('wp_logout', array($this, 'redirect_after_logout'));

        // Initialize User Profile management
        if (class_exists('YBT_User_Profile')) {
            YBT_User_Profile::instance();
        }

        // Activity logging
        add_action('ybt_tracking_updated', array($this, 'log_tracking_event'));
        add_action('ybt_tracking_created', array($this, 'log_tracking_event'));

        // Body class filter
        add_filter('body_class', array($this, 'add_body_classes'));

        // Global whitespace fix for YBT pages
        add_action('wp_head', array($this, 'inject_global_css_fix'), 100);
    }

    /**
     * Inject global CSS fix for YBT pages to eliminate whitespace
     */
    public function inject_global_css_fix() {
        if (is_page()) {
            $queried_object = get_queried_object();
            if ($queried_object && isset($queried_object->post_name)) {
                $page_slug = $queried_object->post_name;
                
                if (in_array($page_slug, self::YBT_PAGES, true)) {
                    echo '<style>
                        html, body { 
                            margin-top: 0 !important; 
                            padding-top: 0 !important; 
                        }
                        #wpadminbar { display: none !important; }
                        body.admin-bar, body.logged-in { 
                            margin-top: 0 !important; 
                            padding-top: 0 !important; 
                        }
                        .ybt-navbar-modern {
                            top: 0 !important;
                        }
                    </style>';
                }
            }
        }
    }

    /**
     * Add custom classes to the body element for YBT pages
     */
    public function add_body_classes($classes) {
        if (is_page()) {
            $queried_object = get_queried_object();
            if ($queried_object && isset($queried_object->post_name)) {
                $page_slug = $queried_object->post_name;
                
                if (in_array($page_slug, self::YBT_PAGES, true)) {
                    $classes[] = 'ybt-page';
                    $classes[] = 'ybt-dashboard';
                    $classes[] = 'ybt-' . $page_slug;
                }
            }
        }
        return $classes;
    }

    /**
     * Activation hook - This should be called from the main plugin file
     * using: register_activation_hook(__FILE__, array('YBT_Core', 'activate'));
     */
    public static function activate() {
        // Create database tables
        if (class_exists('YBT_Migration')) {
            YBT_Migration::run_all();
        } elseif (class_exists('YBT_Database')) {
            YBT_Database::create_tables();
        }

        // Create required pages
        self::create_required_pages();

        // Flush rewrite rules
        flush_rewrite_rules();

        // Set current version for future upgrades
        update_option('ybt_plugin_version', YBT_VERSION);
        update_option('ybt_db_version', YBT_VERSION);

        // Show activation notice
        set_transient('ybt_activation_notice', true, 30);
    }

    /**
     * Version upgrade handler
     */
    public function check_version_upgrade() {
        $current_version = get_option('ybt_plugin_version', '1.0');
        $db_version = get_option('ybt_db_version', '1.0');

        if (version_compare($current_version, $this->version, '<')) {
            // Run version-specific upgrades
            $this->run_upgrades($current_version);
            update_option('ybt_plugin_version', $this->version);
        }

        if (version_compare($db_version, $this->db_version, '<')) {
            // Run database upgrades
            $this->run_db_upgrades($db_version);
            update_option('ybt_db_version', $this->db_version);
        }
    }

    /**
     * Run database upgrades
     */
    private function run_db_upgrades($from_version) {
        // Delegate to YBT_Migration for schema version tracking and upgrades
        if (class_exists('YBT_Migration')) {
            YBT_Migration::run_pending();
        } elseif (class_exists('YBT_Database')) {
            YBT_Database::create_tables();
        }
    }

    /**
     * Run version-specific upgrades
     */
    private function run_upgrades($from_version) {
        if (version_compare($from_version, '3.0', '<')) {
            // Upgrade tasks for v3.0
            $this->migrate_legacy_data();
        }

        if (version_compare($from_version, '3.2', '<')) {
            // Upgrade tasks for v3.2
            $this->add_missing_indexes();
        }
    }

    /**
     * Placeholder for migrating legacy data
     */
    private function migrate_legacy_data() {
        // Implement data migration logic here if needed
    }

    /**
     * Placeholder for adding missing indexes
     */
    private function add_missing_indexes() {
        // Implement index addition logic here if needed
    }

    /**
     * Create required pages with duplicate prevention
     */
    private static function create_required_pages() {
        $pages = array(
            'dashboard' => array('title' => 'Dashboard', 'content' => '[ybt_dashboard]'),
            // Add other pages as needed
        );

        foreach ($pages as $slug => $page_data) {
            // Check by slug to prevent duplicates (get_page_by_path is not deprecated)
            $page_by_slug = get_page_by_path($slug);

            if (!$page_by_slug) {
                // Get safe author ID
                $author_id = get_current_user_id();
                if (!$author_id) {
                    $admins = get_users(array('role' => 'administrator', 'number' => 1));
                    $author_id = !empty($admins) ? $admins[0]->ID : 1;
                }

                $page_id = wp_insert_post(array(
                    'post_title'   => $page_data['title'],
                    'post_name'    => $slug,
                    'post_content' => $page_data['content'],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                    'post_author'  => $author_id
                ));

                if (is_wp_error($page_id)) {
                    error_log('YBT: Failed to create page ' . $slug . ': ' . $page_id->get_error_message());
                }
            }
        }
    }



    /**
     * Handle authentication redirects securely
     */
    public function handle_authentication_redirects() {
        if (!is_page()) {
            return;
        }

        $queried_object = get_queried_object();
        if (!$queried_object || !isset($queried_object->post_name)) {
            return;
        }

        $page_slug = $queried_object->post_name;

        // Protected YBT page requiring login
        if (in_array($page_slug, self::YBT_PAGES, true) && !is_user_logged_in()) {
            wp_safe_redirect(home_url('/login/?redirect_to=' . urlencode(home_url($_SERVER['REQUEST_URI']))));
            exit;
        }

        // Logged-in user trying to access login/register
        if (is_user_logged_in() && in_array($page_slug, self::PUBLIC_PAGES, true)) {
            wp_safe_redirect(home_url('/dashboard/'));
            exit;
        }
    }

    /**
     * Conditionally hide admin bar on YBT pages
     */
    public function conditionally_hide_admin_bar() {
        if (is_user_logged_in() && is_page()) {
            $queried_object = get_queried_object();
            if ($queried_object && isset($queried_object->post_name)) {
                $page_slug = $queried_object->post_name;
                if (in_array($page_slug, self::YBT_PAGES, true)) {
                    show_admin_bar(false);
                }
            }
        }
    }

    /**
     * Assign custom user ID on registration
     */
    public function assign_custom_user_id($user_id) {
        // Implement custom user ID assignment if needed
    }

    /**
     * Redirect after logout
     */
    public function redirect_after_logout() {
        wp_safe_redirect(home_url('/login/'));
        exit;
    }

    /**
     * Log tracking events
     */
    public function log_tracking_event() {
        // Implement event logging as needed
    }
}

// NOTE: Activation hook is registered in the main plugin file (ybt-packer-service.php)
// using YBT_Activator::activate(). The YBT_Core::activate() method is kept for
// backward compatibility but is NOT registered as an activation hook here to avoid
// duplicate activation (double page creation, double table creation).
// To use YBT_Core::activate() instead, update the main plugin file's register_activation_hook call.

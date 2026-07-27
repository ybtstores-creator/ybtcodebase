<?php
/**
 * Plugin Name: YBT Packer Service
 * Plugin URI: https://yourcompany.com/ybt-packer-service
 * Description: Professional freight packaging and tracking management system with advanced analytics and automation.
 * Version: 3.4
 * Author: YBT Solutions
 * Author URI: https://yourcompany.com
 * Text Domain: ybt-packer
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Plugin Constants
define( 'YBT_VERSION', '3.4' );
define( 'YBT_PLUGIN_FILE', __FILE__ );
define( 'YBT_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'YBT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'YBT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'YBT_MIN_PHP_VERSION', '7.4' );
define( 'YBT_MIN_WP_VERSION', '5.0' );
define( 'YBT_DEBUG', defined('WP_DEBUG') && WP_DEBUG );

// =============================================================================
// 1. SYSTEM REQUIREMENTS CHECK
// =============================================================================
function ybt_check_requirements() {
	if ( version_compare( PHP_VERSION, YBT_MIN_PHP_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'ybt_php_version_notice' );
		return false;
	}

	if ( version_compare( get_bloginfo( 'version' ), YBT_MIN_WP_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'ybt_wp_version_notice' );
		return false;
	}

	return true;
}

function ybt_php_version_notice() {
	echo '<div class="notice notice-error is-dismissible"><p><strong>YBT Packer Service:</strong> Requires PHP ' . esc_html(YBT_MIN_PHP_VERSION) . ' or higher. Current version: ' . esc_html(PHP_VERSION) . '</p></div>';
}

function ybt_wp_version_notice() {
	echo '<div class="notice notice-error is-dismissible"><p><strong>YBT Packer Service:</strong> Requires WordPress ' . esc_html(YBT_MIN_WP_VERSION) . ' or higher.</p></div>';
}

// System Requirements Check - stop loading if requirements not met
if ( ! ybt_check_requirements() ) {
	return;
}

// =============================================================================
// 2.  AUTOLOADER ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â classes load on first use via ybt-autoloader.php
// =============================================================================
$autoloader_path = YBT_PLUGIN_PATH . 'includes/ybt-autoloader.php';
if ( file_exists( $autoloader_path ) ) {
	require_once $autoloader_path;
	ybt_autoloader()->init();
}

// =============================================================================
// 3.  ACTIVATION HOOKS
// =============================================================================
require_once YBT_PLUGIN_PATH . 'includes/class-ybt-activator.php';
register_activation_hook( __FILE__, array( 'YBT_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'YBT_Activator', 'deactivate' ) );
register_uninstall_hook( __FILE__, array( 'YBT_Activator', 'uninstall' ) );

// =============================================================================
// 4.  PROCEDURAL BOOTSTRAP ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â these register hooks at file scope
// =============================================================================
$bootstrap_files = [

	// Hybrids: class + globally-used wrapper functions
	"includes/class-ybt-auth-module.php",
	"includes/class-ybt-cache.php",
	"includes/class-ybt-config.php",
	"includes/class-ybt-core.php",
	"includes/class-ybt-tracking-module.php",
	"includes/class-ybt-validator.php",
	"includes/class-ybt-logger.php",
	"includes/class-ybt-encryption.php",
	"includes/class-ybt-memory-manager.php",
	"includes/class-ybt-performance.php",
	"includes/class-ybt-migration.php",
	"includes/class-ybt-database.php",
	"includes/class-ybt-ajax-handler.php",
	"includes/class-ybt-tracking-ajax.php",
	"includes/class-ybt-auth-ajax.php",
	// Hook-registering constructors
	"includes/class-ybt-admin.php",
	"includes/class-ybt-shortcodes.php",
	"includes/class-ybt-packing-export.php",
	"includes/class-ybt-invoice.php",
	"includes/class-ybt-automation.php",
	"includes/class-ybt-admin-menu-style.php",
	// Pure-procedural AJAX-handler files
	"includes/ajax-helpers.php",
	"includes/authentication.php",
	"includes/tracking.php",
	"includes/file-upload.php",
	"includes/settings.php",
	"includes/export.php",
	"includes/bulk-operations.php",
	"includes/chat.php",
	"includes/dashboard-stats.php",
	"includes/mobile-auth.php",
	"includes/mobile-tracking.php",
	"includes/mobile-dashboard.php",
	"includes/ybt-offline-sync.php",
	"includes/api-bootstrap.php",
	"includes/api-loader.php",
	"includes/rest-api.php",
	"includes/admin-rest-api.php",
	"includes/admin-settings-handlers.php",
	"includes/admin-password-reset-notify.php",
	"includes/ybt-app-update-handlers.php",
	"includes/ybt-mobile-sync-handler.php",
	"includes/enqueue-scripts.php",
];

foreach ( $bootstrap_files as $file ) {
	$file_path = YBT_PLUGIN_PATH . $file;
	if ( file_exists( $file_path ) ) require_once $file_path;
}

// =============================================================================
// 4b. REGISTER CLASS-BASED AJAX HANDLERS
// =============================================================================
// The auth/tracking AJAX actions were migrated from procedural
// functions (in authentication.php, tracking.php) into
// YBT_Ajax_Handler subclasses. Those classes only bind their wp_ajax_* hooks
// when ::register() is called — so this step is required or the endpoints
// (login, registration, all admin/user tracking) are dead.
// Runs at file scope during plugin load, matching the original registration timing.
// Auto-discover and register all YBT_Ajax_Handler subclasses.
// New handler classes are picked up automatically — no manual edits needed.
if ( class_exists( 'YBT_Ajax_Handler' ) ) {
	YBT_Ajax_Handler::register_all();
}

// =============================================================================
// 5.  INITIALIZE PLUGIN
// =============================================================================
function ybt_init_plugin() {
	// Initialize Core (handles init, admin_menu, assets, etc.)
	if ( class_exists( 'YBT_Core' ) ) {
		$core = YBT_Core::instance();
	}

	// Initialize Automation & Invoices
	if ( class_exists( 'YBT_Automation' ) ) {
		YBT_Automation::instance();
	}
	if ( class_exists( 'YBT_Invoice' ) ) {
		YBT_Invoice::instance();
	}

	// Performance: Start profiling main init (only if function exists)
	if ( function_exists( 'ybt_profile_start' ) ) {
		ybt_profile_start( 'plugin_initialization' );
	}

	// Check for database updates
	$stored_version = get_option( 'ybt_db_version', '0' );
	if ( version_compare( $stored_version, YBT_VERSION, '<' ) ) {
		if ( class_exists( 'YBT_Database' ) ) {
			YBT_Database::create_tables();
		}
		update_option( 'ybt_db_version', YBT_VERSION );
	}

	if ( function_exists( 'ybt_profile_stop' ) ) {
		ybt_profile_stop( 'plugin_initialization' );
	}
}
add_action( 'plugins_loaded', 'ybt_init_plugin' );

// Initialize Admin (must be loaded before admin_menu hook fires)
function ybt_init_admin() {
	if ( class_exists( 'YBT_Admin' ) ) {
		new YBT_Admin();
	}
}
add_action( 'plugins_loaded', 'ybt_init_admin', 20 );

// =============================================================================
// 5. SECURITY INITIALIZATION
// =============================================================================
function ybt_init_security() {
	// Rate limiting for AJAX requests
	add_action( 'wp_ajax_ybt_rate_limit_check', 'ybt_rate_limit_check' );
	add_action( 'wp_ajax_nopriv_ybt_rate_limit_check', 'ybt_rate_limit_check' );

	// Add plugin action links
	add_filter( 'plugin_action_links_' . YBT_PLUGIN_BASENAME, 'ybt_plugin_action_links' );
	
	// Add security headers
	add_action( 'send_headers', 'ybt_add_security_headers' );
}
add_action( 'init', 'ybt_init_security' );

// Security Headers (CORS + Security)
// FIXED: Implement proper origin validation instead of wildcard
function ybt_add_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	
	// SECURITY FIX: Enforce HTTPS site-wide (excluding AJAX requests and optionally localhost)
	$enforce_https = get_option('ybt_enforce_https', '1') === '1';
	// SECURITY FIX: Base the localhost bypass only on REMOTE_ADDR (the real TCP peer),
	// not the client-supplied Host header. A spoofed "Host: *.localhost" must not disable HTTPS enforcement.
	$is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', array('127.0.0.1', '::1'), true);
	
	if ( $enforce_https && ! is_ssl() && ! defined('WP_CLI') && ! defined('DOING_AJAX') && !$is_local ) {
		// SECURITY FIX: Validate HTTP_HOST against site URL to prevent open redirect
		$site_host = wp_parse_url(get_option('siteurl'), PHP_URL_HOST);
		$host = $_SERVER['HTTP_HOST'] ?? '';
		if ($host && $site_host && $host !== $site_host) {
			$host = $site_host;
		}
		header( 'Location: https://' . $host . $_SERVER['REQUEST_URI'], true, 301 );
		exit;
	}
	
	// C20: Delegate CORS to YBT_CORS_Guard (single source of truth)
	if ( class_exists( 'YBT_CORS_Guard' ) ) {
		YBT_CORS_Guard::send_headers();
	} else {
		// Minimal fallback if guard isn't loaded yet
		header('Access-Control-Allow-Origin: ' . esc_url_raw(get_option('siteurl')));
		header('Access-Control-Allow-Credentials: true');
		header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
		header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce, X-Requested-With, X-API-Key');
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS' ) {
			exit( 0 );
		}
	}

	// Standard security headers
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-XSS-Protection: 1; mode=block' );
	
	// Content-Security-Policy (CSP) - Enhanced security
	// SECURITY FIX (L2): Replaced blanket 'unsafe-inline' for script-src with a per-request
	// nonce, so only inline scripts that carry the matching nonce execute. This restores the
	// XSS mitigation that 'unsafe-inline' disabled. style-src retains 'unsafe-inline' because
	// templates emit dynamic inline styles and Font Awesome injects style rules at runtime.
	$csp_script_nonce = function_exists('wp_create_nonce') ? wp_create_nonce('csp-script') : '';
	$script_src = "script-src 'self'";
	if ($csp_script_nonce !== '') {
		$script_src .= " 'nonce-" . $csp_script_nonce . "'";
	} else {
		// Fallback only if nonce generation is unavailable (should not happen in WP context).
		$script_src .= " 'unsafe-inline'";
	}
	$script_src .= ' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://unpkg.com';

	$csp_directives = array(
		"default-src 'self' data: blob:",
		$script_src,
		"style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
		"font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
		"img-src 'self' data: blob: https:",
		"connect-src 'self' https:",
		"frame-ancestors 'self'",
		"base-uri 'self'",
		"form-action 'self'"
	);
	header('Content-Security-Policy: ' . implode('; ', $csp_directives));

	// SECURITY FIX (L2): Expose the CSP script nonce so templates can tag their inline scripts.
	// Templates should add a nonce attribute to inline script tags, using:
	//   wp_create_nonce('csp-script')
	// e.g. <script nonce="..."> where the nonce value is esc_attr(wp_create_nonce('csp-script')).
	// The nonce is per-request and HMAC-backed by WP salts.
	if (!defined('YBT_CSP_SCRIPT_NONCE') && $csp_script_nonce !== '') {
		define('YBT_CSP_SCRIPT_NONCE', $csp_script_nonce);
	}
}

// =============================================================================
// 6. RATE LIMITING FUNCTION
// =============================================================================
function ybt_rate_limit_check() {
	check_ajax_referer( 'ybt_nonce', 'nonce' );

	$action = isset( $_POST['action_type'] ) ? sanitize_text_field( $_POST['action_type'] ) : 'general';
	// SECURITY FIX: Enforce server-side limits, ignore client-supplied values
	$max_attempts = 5;
	$window_seconds = 300;

	// Use helper function if available, otherwise fallback
	if ( function_exists( 'ybt_check_rate_limit' ) ) {
		if ( ! ybt_check_rate_limit( $action, $max_attempts, $window_seconds ) ) {
			wp_send_json_error( array(
				'allowed' => false,
				'message' => 'Rate limit exceeded. Please try again later.',
			) );
			return;
		}
		wp_send_json_success( array( 'allowed' => true ) );
	} else {
		// Fallback inline implementation
		$ip = function_exists( 'ybt_get_client_ip' ) ? ybt_get_client_ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '0.0.0.0' );
		$transient_name = 'ybt_rl_' . $action . '_' . wp_hash( $ip );
		$attempts = get_transient( $transient_name );

		if ( false === $attempts ) {
			set_transient( $transient_name, 1, $window_seconds );
			wp_send_json_success( array( 'allowed' => true, 'attempts' => 1 ) );
			return;
		}

		if ( $attempts >= $max_attempts ) {
			wp_send_json_error( array(
				'allowed' => false,
				'message' => 'Rate limit exceeded. Please try again later.',
				'attempts' => $attempts,
			) );
			return;
		}

		set_transient( $transient_name, $attempts + 1, $window_seconds );
		wp_send_json_success( array( 'allowed' => true, 'attempts' => $attempts + 1 ) );
	}
}

// =============================================================================
// 7. PLUGIN ACTION LINKS
// =============================================================================
function ybt_plugin_action_links( $links ) {
	$plugin_links = array(
		'<a href="' . admin_url( 'admin.php?page=ybt-packer' ) . '">' . __( 'Dashboard', 'ybt-packer' ) . '</a>',
		'<a href="' . admin_url( 'admin.php?page=ybt-settings' ) . '">' . __( 'Settings', 'ybt-packer' ) . '</a>',
		'<a href="https://yourcompany.com/docs/ybt-packer" target="_blank">' . __( 'Documentation', 'ybt-packer' ) . '</a>',
	);

	return array_merge( $plugin_links, $links );
}

// =============================================================================
// 8. GET CLIENT IP / RATE LIMITING / JWT / CSRF
// All owned by YBT_Auth_Module (includes/class-ybt-auth-module.php), loaded
// first in the bootstrap list. The global wrapper functions (ybt_get_client_ip,
// ybt_check_rate_limit, etc.) delegate to the module automatically.
// =============================================================================

// =============================================================================
// 9. HELPER: ICON ENQUEUE (For third-party integrations if needed)
// =============================================================================
function ybt_enqueue_icons() {
	wp_enqueue_style( 'font-awesome', YBT_PLUGIN_URL . 'assets/vendor/font-awesome.min.css', array(), '6.5.0' );
}

// =============================================================================
// 10. OPTIMIZED DATA RETRIEVAL - Dashboard Stats
// FIXED: Removed %i placeholder for WordPress 5.0 compatibility
// =============================================================================
function ybt_get_dashboard_stats( $force_refresh = false ) {
	if ( $force_refresh ) {
		if ( function_exists( 'ybt_cache' ) ) {
			ybt_cache()->invalidate_tracking_cache();
		}
	}

	if ( ! function_exists( 'ybt_cache' ) ) {
		return false;
	}

	return ybt_cache()->remember( 'dashboard_main_stats', function() {
		global $wpdb;
		$table = $wpdb->prefix . 'ybt_tracking';

		// Check table exists using helper if available
		if ( function_exists( 'ybt_table_exists' ) ) {
			if ( ! ybt_table_exists( $table ) ) {
				return false;
			}
		} else {
			if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) ) !== $table ) {
				return false;
			}
		}

		// FIXED: Direct table concatenation instead of %i placeholder (WP 5.0 compatible)
		// Note: $table is already validated against whitelist, safe for direct use
		$results = $wpdb->get_row( $wpdb->prepare( "
			SELECT
				COUNT(*) as total,
				SUM(CASE WHEN status = %s THEN 1 ELSE 0 END) as not_received,
				SUM(CASE WHEN status = %s THEN 1 ELSE 0 END) as received,
				SUM(CASE WHEN status = %s THEN 1 ELSE 0 END) as packing_in_progress,
				SUM(CASE WHEN status = %s THEN 1 ELSE 0 END) as packed,
				SUM(CASE WHEN status = %s THEN 1 ELSE 0 END) as completed,
				SUM(CASE WHEN DATE(date_added) = CURDATE() THEN 1 ELSE 0 END) as today_added,
				SUM(CASE WHEN status = %s AND date_completed >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week_completed
			FROM {$table}
		", 'not_received', 'received', 'packing_in_progress', 'packed', 'completed', 'completed' ), ARRAY_A );

		if ( ! $results ) {
			return false;
		}

		foreach ( $results as $key => $val ) {
			$results[ $key ] = (int) $val;
		}

		return $results;
	}, 3600, 'dashboard' );
}

// =============================================================================
// 11. CACHE INVALIDATION STRATEGY
// =============================================================================
function ybt_clear_dashboard_cache() {
	if ( function_exists( 'ybt_cache' ) ) {
		ybt_cache()->invalidate_tracking_cache();
	}
}

// =============================================================================
// 12. ASSET OPTIMIZATION HELPER FUNCTIONS
// FIXED: Check plugin basename in activation hook
// =============================================================================
function ybt_optimize_logo_image( $plugin = '', $network_wide = false ) {
	// Only run optimization for THIS plugin
	if ( $plugin && $plugin !== YBT_PLUGIN_BASENAME ) {
		return;
	}

	$logo_path = YBT_PLUGIN_PATH . 'assets/ybt-logo-main.png';
	$optimized_path = YBT_PLUGIN_PATH . 'assets/ybt-logo-main-optimized.webp';

	if ( file_exists( $logo_path ) && ! file_exists( $optimized_path ) ) {
		if ( function_exists( 'imagewebp' ) && function_exists( 'imagecreatefrompng' ) ) {
			$image = @imagecreatefrompng( $logo_path );
			if ( $image ) {
				// Enable transparency for WebP
				imagepalettetotruecolor( $image );
				imagealphablending( $image, true );
				imagesavealpha( $image, true );

				imagewebp( $image, $optimized_path, 80 );
				imagedestroy( $image );
			}
		}
	}
}

/**
 * Get the optimized logo URL if available
 */
function ybt_get_logo_url() {
	$optimized_rel = 'assets/ybt-logo-main-optimized.webp';
	$default_rel = 'assets/ybt-logo-main.png';

	if ( file_exists( YBT_PLUGIN_PATH . $optimized_rel ) ) {
		return YBT_PLUGIN_URL . $optimized_rel;
	}

	return YBT_PLUGIN_URL . $default_rel;
}

// Run optimization on plugin activation (with proper hook signature)
add_action( 'activated_plugin', 'ybt_optimize_logo_image', 10, 2 );

// =============================================================================
// 13. ERROR LOGGING
// =============================================================================
if ( ! function_exists( 'ybt_log_error' ) ) {
	function ybt_log_error( $message, $context = array() ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'YBT Packer: ' . $message . ' Context: ' . wp_json_encode( $context ) );
		}
	}
}

// =============================================================================
// 14. SECURITY LOGGING
// NOTE: ybt_log_security_event() is defined in includes/ajax-helpers.php (loaded
// via the bootstrap list above). That is the canonical implementation. This block is
// intentionally empty to avoid duplicate function definitions.
// =============================================================================

// =============================================================================
// 15. PLUGIN UPDATE CHECK
// FIXED: Properly integrate with WordPress update system
// =============================================================================
function ybt_check_for_updates( $transient ) {
	if ( empty( $transient->checked ) ) {
		return $transient;
	}

	$current_version = YBT_VERSION;
	$plugin_slug = YBT_PLUGIN_BASENAME;
	$update_url = 'https://yourcompany.com/api/plugin-version?plugin=ybt-packer-service';

	$response = wp_remote_get( $update_url, array(
		'timeout' => 5,
		'headers' => array(
			'X-YBT-Current-Version' => $current_version
		)
	));

	if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body );

		if ( $data && isset( $data->new_version ) && version_compare( $current_version, $data->new_version, '<' ) ) {
			$plugin_info = new stdClass();
			$plugin_info->slug = dirname( $plugin_slug );
			$plugin_info->plugin = $plugin_slug;
			$plugin_info->new_version = $data->new_version;
			$plugin_info->url = isset( $data->url ) ? $data->url : 'https://yourcompany.com/ybt-packer-service';
			$plugin_info->package = isset( $data->package ) ? $data->package : '';
			$plugin_info->tested = isset( $data->tested ) ? $data->tested : YBT_MIN_WP_VERSION;
			$plugin_info->requires_php = isset( $data->requires_php ) ? $data->requires_php : YBT_MIN_PHP_VERSION;

			$transient->response[ $plugin_slug ] = $plugin_info;
		}
	}

	return $transient;
}
add_filter( 'pre_set_site_transient_update_plugins', 'ybt_check_for_updates' );

// Async update check for admin (non-blocking)
function ybt_check_for_updates_async() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}

	$current_version = YBT_VERSION;
	$update_url = 'https://yourcompany.com/api/plugin-version?plugin=ybt-packer-service';
	
	// Cache check for 12 hours
	$last_check = get_option( 'ybt_last_update_check', 0 );
	$cache_time = 12 * HOUR_IN_SECONDS;
	
	if ( time() - $last_check < $cache_time ) {
		return;
	}

	// Check for updates asynchronously to avoid slowing down admin
	wp_remote_get( $update_url, array(
		'timeout' => 5,
		'blocking' => false,
		'headers' => array(
			'X-YBT-Current-Version' => $current_version
		)
	));
	
	update_option( 'ybt_last_update_check', time() );
}
add_action( 'admin_init', 'ybt_check_for_updates_async' );

// =============================================================================
// 16. FILE INTEGRITY CHECK
// =============================================================================
function ybt_check_file_integrity() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	
	global $missing_files_list;
	$missing_files_list = '';
	
	$critical_files = array(
		'includes/class-ybt-core.php',
		'includes/class-ybt-database.php',
		'includes/ajax-helpers.php',
	);
	
	$missing = array();
	foreach ( $critical_files as $file ) {
		if ( ! file_exists( YBT_PLUGIN_PATH . $file ) ) {
			$missing[] = $file;
		}
	}
	
	if ( ! empty( $missing ) ) {
		$missing_files_list = implode( ', ', $missing );
		add_action( 'admin_notices', 'ybt_missing_files_notice' );
		// Only deactivate if not already being deactivated
		if ( ! defined( 'WP_CLI' ) ) {
			deactivate_plugins( YBT_PLUGIN_BASENAME );
		}
	}
}
add_action( 'admin_init', 'ybt_check_file_integrity' );

function ybt_missing_files_notice() {
	global $missing_files_list;
	echo '<div class="notice notice-error"><p><strong>YBT Packer Service:</strong> Critical files missing: ' . esc_html( $missing_files_list ) . '. Plugin has been deactivated.</p></div>';
}

// =============================================================================
// 17. DATABASE HEALTH CHECK (OPTIMIZED & HOOKED)
// =============================================================================
function ybt_check_database_health() {
	global $wpdb;
	$required_tables = array(
		'ybt_tracking', 'ybt_chat', 'ybt_activity_log', 'ybt_cartons',
		'ybt_payment_settings', 'ybt_warehouse_settings'
	);

	$healthy = true;
	foreach ( $required_tables as $table ) {
		$table_name = $wpdb->prefix . $table;
		
		// Use helper if available
		if ( function_exists( 'ybt_table_exists' ) ) {
			if ( ! ybt_table_exists( $table_name ) ) {
				$healthy = false;
				break;
			}
		} else {
			// Fallback direct query
			if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
				$healthy = false;
				break;
			}
		}
	}

	update_option( 'ybt_db_healthy', $healthy ? '1' : '0' );
	update_option( 'ybt_last_db_health_check', time() );

	return $healthy;
}
// FIXED: Actually hook the database health check so it runs
add_action( 'admin_init', 'ybt_check_database_health' );

// =============================================================================
// 18. PLUGIN LOADED HOOK (Fire after everything is initialized)
// FIXED: Hook to plugins_loaded instead of firing at file include time.
// The previous do_action() ran during require_once, before WordPress hooks
// had fired, meaning listeners executed before plugins_loaded with an
// incomplete environment.
// =============================================================================
add_action( 'plugins_loaded', function() {
	do_action( 'ybt_packer_loaded' );
}, 99 );

// =============================================================================
// 19. FRONTEND REDESIGN CSS ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Load on all non-admin pages
// =============================================================================
function ybt_enqueue_frontend_redesign() {
	// Only load on frontend (non-admin) pages
	if ( is_admin() ) {
		return;
	}

	// Core design system
	wp_enqueue_style( 'ybt-tokens', YBT_PLUGIN_URL . 'assets/css/ybt-tokens.css', array(), '2.0' );
	wp_enqueue_style( 'ybt-themes', YBT_PLUGIN_URL . 'assets/css/ybt-themes.css', array( 'ybt-tokens' ), '2.0' );
	wp_enqueue_style( 'ybt-user', YBT_PLUGIN_URL . 'assets/css/user.css', array( 'ybt-themes' ), '2.0' );
	wp_enqueue_style( 'ybt-redesign', YBT_PLUGIN_URL . 'assets/css/frontend-redesign.css', array( 'ybt-user' ), '2.0' );

	// Google Fonts
	wp_enqueue_style( 'ybt-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap', array(), null );
}
add_action( 'wp_enqueue_scripts', 'ybt_enqueue_frontend_redesign', 99 );

// =============================================================================
// 20. LAZY MODULE LOADER ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Analytics, Notifications, Optimizer
// =============================================================================
// These three focused modules only load when their admin pages are visited,
// keeping the main request lightweight. Each module owns its AJAX handlers
// and uses the shared YBT_Tracking_Queries helper for SQL.
// =============================================================================
function ybt_lazy_load_modules() {
	// Only lazy-load on admin pages
	if ( ! is_admin() || ! isset( $_GET['page'] ) ) {
		return;
	}

	$page = sanitize_text_field( $_GET['page'] );

	// Map of admin page slug ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ module file and class name
	$module_map = array(
		'ybt-analytics'              => array(
			'file'  => 'includes/modules/class-ybt-analytics.php',
			'class' => 'YBT_Analytics',
		),
		'ybt-smart-dashboard'        => array(
			'file'  => 'includes/modules/class-ybt-analytics.php',
			'class' => 'YBT_Analytics',
		),
		'ybt-smart-notifications'    => array(
			'file'  => 'includes/modules/class-ybt-notifications-module.php',
			'class' => 'YBT_Notifications_Module',
		),
		'ybt-notifications'          => array(
			'file'  => 'includes/modules/class-ybt-notifications-module.php',
			'class' => 'YBT_Notifications_Module',
		),
		'ybt-optimizer'              => array(
			'file'  => 'includes/modules/class-ybt-optimizer.php',
			'class' => 'YBT_Optimizer',
		),
		'ybt-tools'                  => array(
			'file'  => 'includes/modules/class-ybt-optimizer.php',
			'class' => 'YBT_Optimizer',
		),
		// Dashboard also benefits from analytics for KPI cards
		'ybt-packer'                 => array(
			'file'  => 'includes/modules/class-ybt-analytics.php',
			'class' => 'YBT_Analytics',
		),
		// ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ Packing module ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬ÃƒÂ¢Ã¢â‚¬ÂÃ¢â€šÂ¬
		'ybt-process-packing'        => array(
			'file'  => 'includes/modules/class-ybt-packing-module.php',
			'class' => 'YBT_Packing_Module',
		),
		'ybt-manage-cartons'         => array(
			'file'  => 'includes/modules/class-ybt-packing-module.php',
			'class' => 'YBT_Packing_Module',
		),
		'ybt-invoices'               => array(
			'file'  => 'includes/modules/class-ybt-packing-module.php',
			'class' => 'YBT_Packing_Module',
		),
	);

	if ( isset( $module_map[ $page ] ) ) {
		$module = $module_map[ $page ];
		$file_path = YBT_PLUGIN_PATH . $module['file'];

		if ( file_exists( $file_path ) ) {
			require_once $file_path;
			if ( method_exists( $module['class'], 'bootstrap' ) ) {
				call_user_func( array( $module['class'], 'bootstrap' ) );
			}
		}
	}
}
add_action( 'admin_init', 'ybt_lazy_load_modules', 30 );

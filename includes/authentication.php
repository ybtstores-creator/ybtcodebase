<?php
/**
 * YBT Authentication AJAX Handlers
 *
 * @since 3.7 — All handlers migrated to YBT_Auth_Ajax (class-ybt-auth-ajax.php).
 * This file is kept as a stub for backward compatibility with any code that
 * may still require_once it.
 *
 * @package YBT_Packer
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* Authentication handlers are now registered via YBT_Auth_Ajax::register()
 * in ybt-packer-service.php. Do NOT add procedural handlers here.
 *
 * See: includes/class-ybt-auth-ajax.php
 *   - handle_login()
 *   - handle_register()
 *   - handle_update_profile()
 *   - handle_reset_password_request()
 */

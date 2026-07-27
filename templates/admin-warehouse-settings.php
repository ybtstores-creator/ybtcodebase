<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

global $wpdb;
$table_name = $wpdb->prefix . 'ybt_warehouse_settings';
// SECURITY FIX (M1): Use prepare() with esc_like() instead of direct interpolation
$table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_name))) === $table_name;

$air_settings = null;

if ($table_exists) {
    // SECURITY FIX (M1): Use prepare() for the query
    $air_settings = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM `{$wpdb->prefix}ybt_warehouse_settings` WHERE shipping_type = %s ORDER BY date_created DESC LIMIT 1",
        'air'
    ));
}
?>

<style>
.ybt-admin-wrapper {
    max-width: 900px;
    margin: 20px auto 0;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.ybt-hero-header {
    background: linear-gradient(135deg, #0B7A70 0%, #0891B2 100%);
    border-radius: 16px;
    padding: 40px 32px;
    margin-bottom: 24px;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 8px 32px rgba(11, 122, 112, 0.25);
    backdrop-filter: blur(10px);
}

.ybt-hero-header .ybt-hero-icon {
    width: 56px;
    height: 56px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
    backdrop-filter: blur(4px);
}

.ybt-hero-header h1 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: -0.3px;
}

.ybt-hero-header p {
    margin: 4px 0 0;
    opacity: 0.85;
    font-size: 14px;
}

.ybt-card-glass {
    background: var(--ybt-card-bg);
    border: 1px solid var(--ybt-card-border);
    border-radius: 14px;
    box-shadow: var(--ybt-card-shadow);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    margin-bottom: 20px;
    overflow: hidden;
}

.ybt-card-glass .card-header {
    padding: 18px 24px;
    border-bottom: 1px solid rgba(11, 122, 112, 0.1);
    display: flex;
    align-items: center;
    gap: 10px;
}

.ybt-card-glass .card-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: var(--ybt-text);
}

.ybt-card-glass .card-body {
    padding: 24px;
}

.ybt-card-glass .form-table th {
    font-weight: 600;
    color: var(--ybt-text);
    padding: 14px 12px;
    width: 180px;
    vertical-align: top;
}

.ybt-card-glass .form-table td {
    padding: 10px 12px;
}

.ybt-card-glass .form-table input[type="text"],
.ybt-card-glass .form-table input[type="email"],
.ybt-card-glass .form-table textarea {
    width: 100% !important;
    max-width: 520px;
    padding: 10px 14px;
    border: 1px solid var(--ybt-input-border);
    border-radius: 8px;
    background: var(--ybt-input-bg);
    color: var(--ybt-text);
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
    box-sizing: border-box;
}

.ybt-card-glass .form-table input[type="text"]:focus,
.ybt-card-glass .form-table input[type="email"]:focus,
.ybt-card-glass .form-table textarea:focus {
    border-color: var(--ybt-primary);
    box-shadow: 0 0 0 3px rgba(11, 122, 112, 0.12);
    outline: none;
}

.ybt-card-glass .form-table label {
    font-size: 14px;
    color: var(--ybt-text);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
}

.ybt-card-glass .form-table label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: var(--ybt-primary);
}

.ybt-card-glass .submit {
    padding-top: 10px;
}

.ybt-card-glass .submit .button-primary,
.ybt-btn-primary {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-primary-light) 100%) !important;
    color: #fff !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 10px 24px !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(11, 122, 112, 0.3);
    transition: transform 0.15s, box-shadow 0.15s;
}

.ybt-card-glass .submit .button-primary:hover,
.ybt-btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(11, 122, 112, 0.4);
}

.ybt-card-glass .submit .button-primary:active,
.ybt-btn-primary:active {
    transform: translateY(0);
}

.ybt-notice-glass {
    background: rgba(254, 226, 226, 0.5);
    border: 1px solid rgba(239, 68, 68, 0.2);
    border-radius: 10px;
    padding: 16px 20px;
    backdrop-filter: blur(8px);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.ybt-notice-glass p {
    margin: 4px 0;
    color: #991b1b;
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon"><i class="fas fa-warehouse"></i></div>
        <div>
            <h1>Warehouse Settings</h1>
            <p>Configure your warehouse address, contact details, and operating hours.</p>
        </div>
    </div>

    <?php if (!$table_exists): ?>
        <div class="ybt-notice-glass">
            <div>
                <p><strong>Database Error:</strong> The warehouse settings table is missing.</p>
                <p><button id="fix-db-table" class="ybt-btn-primary" style="margin-top:8px;">Create Missing Table</button></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="ybt-admin-container">
        <div class="ybt-card-glass">
            <div class="card-header">
                <h3><i class="fas fa-box-open" style="color:var(--ybt-gold);margin-right:6px;"></i> Warehouse Settings</h3>
            </div>
            <div class="card-body">
                <form class="warehouse-settings-form" data-type="air">
                    <table class="form-table">
                        <tr>
                            <th scope="row">Status</th>
                            <td>
                                <label><input type="checkbox" class="is_active" <?php echo ($air_settings && $air_settings->is_active) ? 'checked' : ''; ?>> Enable this warehouse address</label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Warehouse Address</th>
                            <td>
                                <textarea class="address" rows="4" required><?php echo $air_settings ? esc_textarea($air_settings->address) : "YBT Warehouse\n1234 Main Street\nSuite 100\nMiami, FL 33101\nUnited States"; ?></textarea>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Phone</th>
                            <td>
                                <input type="text" class="phone"
                                       value="<?php echo $air_settings ? esc_attr($air_settings->phone) : '+1 (555) 123-4567'; ?>">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Email</th>
                            <td>
                                <input type="email" class="email"
                                       value="<?php echo $air_settings ? esc_attr($air_settings->email) : 'warehouse@ybtpacker.com'; ?>">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Operating Hours</th>
                            <td>
                                <input type="text" class="hours"
                                       value="<?php echo $air_settings ? esc_attr($air_settings->hours) : 'Mon-Fri 9AM-6PM EST'; ?>">
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="submit" class="button-primary">Save Warehouse Settings</button>
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-warehouse-settings.js and enqueued via wp_enqueue_script -->

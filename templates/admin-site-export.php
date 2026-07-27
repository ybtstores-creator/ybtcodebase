<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Get counts for display
$tracking_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking");
$messages_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_admin_messages");
$chat_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_chat");
$cartons_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_cartons");
$payment_settings_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_payment_settings");
$batch_payments_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_batch_payments");
$warehouse_settings_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_warehouse_settings");
?>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-content">
            <div class="ybt-hero-icon">
                <i class="fas fa-file-export"></i>
            </div>
            <div class="ybt-hero-text">
                <h1>Site Export</h1>
                <p>Export your YBT Packer Service data for backup or migration.</p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Export Site Data</h2>
        <p>Export all YBT Packer Service data to a JSON file for backup or migration purposes.</p>

        <div class="export-summary">
            <h3>Data Summary</h3>
            <ul>
                <li><strong>Tracking Numbers:</strong> <?php echo esc_html($tracking_count); ?></li>
                <li><strong>Admin Messages:</strong> <?php echo esc_html($messages_count); ?></li>
                <li><strong>Chat Messages:</strong> <?php echo esc_html($chat_count); ?></li>
                <li><strong>Cartons:</strong> <?php echo esc_html($cartons_count); ?></li>
                <li><strong>Payment Settings:</strong> <?php echo esc_html($payment_settings_count); ?></li>
                <li><strong>Batch Payments:</strong> <?php echo esc_html($batch_payments_count); ?></li>
                <li><strong>Warehouse Settings:</strong> <?php echo esc_html($warehouse_settings_count); ?></li>
            </ul>
        </div>

        <div class="export-actions">
            <button id="export-site-data" class="button button-primary">Export Site Data</button>
            <div id="export-status" style="margin-top: 10px;"></div>
        </div>
    </div>

    <div class="card">
        <h3>Export Instructions</h3>
        <ol>
            <li>Click "Export Site Data" to download a JSON file containing all your YBT data</li>
            <li>Save the file in a secure location as a backup</li>
            <li>Use this file with the Site Import feature to restore data on another site</li>
        </ol>

        <div class="notice notice-warning">
            <p><strong>Note:</strong> The export includes all sensitive data. Keep the export file secure and do not share it publicly.</p>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-export.js and enqueued via wp_enqueue_script -->

<style>
.ybt-admin-wrapper {
    max-width: 1200px;
    margin: 20px auto;
    padding: 0 20px;
}

.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%);
    border-radius: 16px;
    padding: 40px;
    margin-bottom: 30px;
    box-shadow: var(--ybt-glass-shadow);
    position: relative;
    overflow: hidden;
}

.ybt-hero-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: var(--ybt-glass-bg);
    backdrop-filter: var(--ybt-glass-blur);
    -webkit-backdrop-filter: var(--ybt-glass-blur);
    border: 1px solid var(--ybt-glass-border);
    border-radius: 16px;
}

.ybt-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 24px;
}

.ybt-hero-icon {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    color: var(--ybt-white);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.ybt-hero-text h1 {
    margin: 0 0 8px 0;
    font-size: 32px;
    font-weight: 700;
    color: var(--ybt-white);
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.ybt-hero-text p {
    margin: 0;
    font-size: 16px;
    color: rgba(255, 255, 255, 0.9);
}

.card {
    background: var(--ybt-glass-bg) !important;
    backdrop-filter: var(--ybt-glass-blur) !important;
    -webkit-backdrop-filter: var(--ybt-glass-blur) !important;
    border: 1px solid var(--ybt-glass-border) !important;
    border-radius: 16px !important;
    padding: 24px !important;
    margin-bottom: 24px !important;
    box-shadow: var(--ybt-glass-shadow) !important;
    transition: all 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 40px rgba(11, 122, 112, 0.15) !important;
}

.card h2, .card h3 {
    color: var(--ybt-text-dark) !important;
    margin-top: 0 !important;
    border-bottom: 2px solid var(--ybt-primary-light);
    padding-bottom: 12px;
}

.card p {
    color: var(--ybt-text-light) !important;
    line-height: 1.6;
}

.export-summary ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
}

.export-summary li {
    background: rgba(11, 122, 112, 0.05);
    padding: 12px 16px;
    border-radius: 8px;
    border-left: 3px solid var(--ybt-primary);
    transition: all 0.2s ease;
}

.export-summary li:hover {
    background: rgba(11, 122, 112, 0.1);
    transform: translateX(4px);
}

.export-summary li strong {
    color: var(--ybt-primary-dark);
}

.export-actions {
    margin-top: 24px;
}

.button-primary {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%) !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 12px 24px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 15px rgba(11, 122, 112, 0.3) !important;
    transition: all 0.3s ease !important;
}

.button-primary:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px rgba(11, 122, 112, 0.4) !important;
}

.notice-warning {
    background: rgba(212, 168, 67, 0.1) !important;
    border-left-color: var(--ybt-gold) !important;
    border-radius: 8px !important;
}

.notice-warning p strong {
    color: var(--ybt-gold);
}

ol {
    padding-left: 20px;
}

ol li {
    margin-bottom: 8px;
    color: var(--ybt-text-light);
}
</style>

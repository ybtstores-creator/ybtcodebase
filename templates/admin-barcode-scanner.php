<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) wp_die('Unauthorized');
?>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-glassmorphism-header">
        <div class="ybt-header-bg"></div>
        <div class="ybt-header-content">
            <div class="ybt-header-icon"><i class="fa fa-barcode"></i></div>
            <h1 class="ybt-page-title">Barcode Scanner</h1>
            <p class="ybt-header-subtitle">Scan barcodes or enter tracking numbers manually</p>
        </div>
    </div>

    <div class="ybt-admin-container">

        <div class="card glass-card">
            <div class="card-header">
                <h3><i class="dashicons dashicons-video-alt3"></i> Scanner</h3>
            </div>
            <div class="card-body">
                <div id="scanner-container" style="width: 100%; max-width: 640px; margin: 0 auto;">
                    <video id="scanner-video" style="width: 100%; border: 2px solid var(--ybt-border); border-radius: var(--ybt-radius);"></video>
                </div>

                <div style="text-align: center; margin-top: 20px;">
                    <button id="start-scan" class="button button-primary">Start Scanner</button>
                    <button id="stop-scan" class="button button-secondary">Stop Scanner</button>
                </div>
            </div>
        </div>

        <div class="card glass-card">
            <div class="card-header">
                <h3><i class="dashicons dashicons-edit"></i> Manual Entry</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; gap: 10px; align-items: flex-end;">
                    <div style="flex: 1;">
                        <label style="display: block; margin-bottom: 6px;">Tracking Number</label>
                        <input type="text" id="manual-tracking" class="form-control" placeholder="Enter tracking number" style="width: 100%; box-sizing: border-box;">
                    </div>
                    <button id="manual-search" class="button button-primary">Search</button>
                </div>
            </div>
        </div>

        <div id="scan-results" style="margin-top: 20px;"></div>

    </div>
</div>

<style>
    .ybt-admin-container { max-width: 800px; margin-top: var(--ybt-space-5); }

    .ybt-glassmorphism-header {
        position: relative;
        border-radius: var(--ybt-radius);
        overflow: hidden;
        padding: var(--ybt-space-8) var(--ybt-space-6);
        margin-bottom: var(--ybt-space-5);
        background: var(--ybt-gradient-header);
        box-shadow: var(--ybt-shadow-primary);
    }

    .ybt-header-bg {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><circle fill="rgba(255,255,255,0.1)" cx="40" cy="40" r="20"/></svg>') repeat;
        opacity: 0.3;
    }

    .ybt-header-content {
        position: relative;
        z-index: 1;
    }

    .ybt-header-icon {
        width: 56px;
        height: 56px;
        border-radius: var(--ybt-radius);
        background: var(--ybt-glass-bg-light);
        backdrop-filter: var(--ybt-glass-blur);
        -webkit-backdrop-filter: var(--ybt-glass-blur);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: var(--ybt-text-inverse);
        margin-bottom: var(--ybt-space-3);
        border: 1px solid var(--ybt-glass-border);
    }

    .ybt-glassmorphism-header .ybt-page-title {
        margin: 0;
        font-size: 1.8em;
        font-weight: 700;
        color: var(--ybt-text-inverse);
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .ybt-header-subtitle {
        margin: var(--ybt-space-2) 0 0;
        font-size: 1em;
        color: rgba(255, 255, 255, 0.85);
    }

    .ybt-admin-container .card {
        background: var(--ybt-glass-bg);
        backdrop-filter: var(--ybt-glass-blur);
        -webkit-backdrop-filter: var(--ybt-glass-blur);
        border-radius: var(--ybt-radius-xl);
        box-shadow: var(--ybt-shadow-glass);
        border: 1px solid var(--ybt-glass-border);
        margin-bottom: var(--ybt-space-5);
    }

    .ybt-admin-container .card-header {
        border-bottom: 1px solid var(--ybt-border-light);
        padding: var(--ybt-space-4) var(--ybt-space-5);
        background: transparent;
    }

    .ybt-admin-container .card-header h3 {
        margin: 0;
        font-size: 1.1em;
        color: var(--ybt-text-primary);
    }

    .ybt-admin-container .card-header h3 i {
        color: var(--ybt-primary);
        margin-right: var(--ybt-space-1);
    }

    .ybt-admin-container .card-body {
        padding: var(--ybt-space-5);
    }

    #scan-results .card {
        background: var(--ybt-glass-bg);
        backdrop-filter: var(--ybt-glass-blur);
        -webkit-backdrop-filter: var(--ybt-glass-blur);
        border-radius: var(--ybt-radius-xl);
        box-shadow: var(--ybt-shadow-glass);
        border: 1px solid var(--ybt-glass-border);
        padding: var(--ybt-space-4);
        margin-bottom: var(--ybt-space-3);
    }
</style>

<?php wp_enqueue_script('ybt-zxing', 'https://unpkg.com/@zxing/library@0.20.0', array(), '0.20.0', true); ?>
<?php wp_enqueue_script('ybt-zxing-init', '', array('ybt-zxing'), YBT_VERSION, true); ?>
<?php wp_add_inline_script('ybt-zxing-init', '
// ZXing library initialized via wp_enqueue_script
if (typeof ZXing === "undefined") {
    console.error("[YBT Scanner] ZXing Library FAILED to load!");
}
'); ?>
<!-- JS extracted to admin-page-barcode-scanner.js and enqueued via wp_enqueue_script -->

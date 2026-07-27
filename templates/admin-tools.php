<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}
?>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-glassmorphism-header">
        <div class="ybt-header-bg"></div>
        <div class="ybt-header-content">
            <div class="ybt-header-icon"><i class="fa fa-tools"></i></div>
            <h1 class="ybt-page-title">Tools & Data Management</h1>
            <p class="ybt-header-subtitle">Export, import, and manage your site data</p>
        </div>
    </div>

    <div class="ybt-admin-container">

        <div class="row">
            <!-- EXPORT SECTION -->
            <div class="col-md-6">
                <div class="card glass-card h-100">
                    <div class="card-header">
                        <h3><i class="dashicons dashicons-download"></i> Export Site Data</h3>
                    </div>
                    <div class="card-body">
                        <p>Download a complete JSON backup of your system. This includes:</p>
                        <ul style="list-style: disc; margin-left: 20px; color: var(--ybt-text-muted);">
                            <li>Tracking Numbers & Statuses</li>
                            <li>Chat History</li>
                            <li>Carton Configurations</li>
                            <li>Settings (Warehouse, Payment)</li>
                        </ul>
                        <button id="btn-export-site" class="button button-primary button-large" style="margin-top: 15px;">
                            Download Backup File
                        </button>
                    </div>
                </div>
            </div>

            <!-- IMPORT SECTION -->
            <div class="col-md-6">
                <div class="card glass-card h-100">
                    <div class="card-header">
                        <h3><i class="dashicons dashicons-upload"></i> Import Site Data</h3>
                    </div>
                    <div class="card-body">
                        <p>Restore data from a previously exported JSON file.</p>
                        <div class="notice notice-warning inline">
                            <p><strong>Warning:</strong> This action adds to existing data. It tries not to create duplicates, but be careful.</p>
                        </div>
                        <form id="form-import-site" style="margin-top: 15px;">
                            <input type="file" name="import_file" accept=".json" required style="margin-bottom: 10px; width: 100%;">
                            <button type="submit" class="button button-secondary">
                                Upload & Import Data
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row" style="margin-top: 20px;">
            <!-- DANGER ZONE: RESET -->
            <div class="col-md-6">
                <div class="card glass-card h-100" style="border-left: 4px solid var(--ybt-danger);">
                    <div class="card-header">
                        <h3 style="color: var(--ybt-danger);"><i class="dashicons dashicons-trash"></i> Reset All Data</h3>
                    </div>
                    <div class="card-body">
                        <p style="color: var(--ybt-danger); font-weight: bold;">DANGER ZONE</p>
                        <p>This will completely <strong>DELETE</strong> all:</p>
                        <ul style="list-style: disc; margin-left: 20px; margin-bottom: 15px;">
                            <li>Tracking Numbers</li>
                            <li>Chat Messages</li>
                            <li>Activity Logs</li>
                            <li>Carton Data</li>
                        </ul>
                        <p><em>Users and Settings will NOT be deleted.</em></p>
                        <button id="btn-reset-all" class="button button-link-delete" style="border: 1px solid var(--ybt-danger); padding: 5px 10px;">
                            Reset Everything
                        </button>
                    </div>
                </div>
            </div>

            <!-- USER RESET -->
            <div class="col-md-6">
                <div class="card glass-card h-100">
                    <div class="card-header">
                        <h3><i class="dashicons dashicons-id"></i> Reset Specific User</h3>
                    </div>
                    <div class="card-body">
                        <p>Wipe all data associated with a specific username (Tracking & Chat).</p>
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <input type="text" id="reset-user-input" placeholder="Enter Username" class="regular-text">
                            <button id="btn-reset-user" class="button">Reset User</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MAINTENANCE TOOLS -->
        <div class="card glass-card" style="margin-top: 20px;">
            <div class="card-header">
                <h3><i class="dashicons dashicons-hammer"></i> Maintenance Tools</h3>
            </div>
            <div class="card-body">
                <table class="widefat fixed striped" style="border:none;">
                    <tbody>
                        <tr>
                            <td><strong>Assign User IDs</strong><br><span class="description">Assigns unique IDs to users with 'Pending' or missing IDs.</span></td>
                            <td style="text-align: right;"><button id="btn-assign-ids" class="button">Assign IDs</button></td>
                        </tr>
                        <tr>
                            <td><strong>Fix Database Tables</strong><br><span class="description">Re-runs the table creation script. Use if you see SQL errors.</span></td>
                            <td style="text-align: right;"><button id="btn-fix-db" class="button">Run Fix</button></td>
                        </tr>
                        <tr>
                            <td><strong>Fix Null Shipping Methods</strong><br><span class="description">Sets any blank shipping methods to 'Sea' default.</span></td>
                            <td style="text-align: right;"><button id="btn-fix-nulls" class="button">Run Fix</button></td>
                        </tr>
                        <tr>
                            <td><strong>Fix Packed Items Date</strong><br><span class="description">Updates date_packed for existing packed items that are missing the timestamp.</span></td>
                            <td style="text-align: right;"><button id="btn-fix-packed-date" class="button">Run Fix</button></td>
                        </tr>
                        <tr>
                            <td><strong>Optimize Images</strong><br><span class="description">Cleans up unused image references in the database.</span></td>
                            <td style="text-align: right;"><button id="btn-opt-img" class="button">Run Optimization</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- JS extracted to admin-page-tools.js and enqueued via wp_enqueue_script -->

<style>
    /* Glassmorphism Tools Page */
    .ybt-admin-container { max-width: 1200px; margin-top: 20px; }

    .ybt-glassmorphism-header {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        padding: 32px 24px;
        margin-bottom: 20px;
        background: linear-gradient(135deg, var(--ybt-primary, #0B7A70) 0%, var(--ybt-secondary, #06B6D4) 100%);
        box-shadow: 0 8px 32px rgba(11, 122, 112, 0.3);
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
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #fff;
        margin-bottom: 12px;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }

    .ybt-glassmorphism-header .ybt-page-title {
        margin: 0;
        font-size: 1.8em;
        font-weight: 700;
        color: #fff;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .ybt-header-subtitle {
        margin: 8px 0 0;
        font-size: 1em;
        color: rgba(255, 255, 255, 0.85);
        font-weight: 400;
    }

    .glass-card {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        border-radius: 12px !important;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06), 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.3s ease;
    }

    .glass-card:hover {
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .glass-card .card-header {
        background: rgba(255, 255, 255, 0.6);
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        border-radius: 12px 12px 0 0;
    }

    .glass-card .card-header h3 { margin: 0; color: var(--ybt-text, #23282d); font-size: 1.1em; }
    .card-body { padding: 20px; }
    .h-100 { height: 100%; }

    .row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
    .col-md-6 { width: 50%; padding: 0 10px; box-sizing: border-box; }
    @media (max-width: 768px) { .col-md-6 { width: 100%; } }
</style>

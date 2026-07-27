<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// REST endpoint URL for the cleanup action.
$cleanup_url = rest_url('ybt-admin/v1/tracking/cleanup-images');
?>
<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-content">
            <h1><i class="fas fa-broom"></i> Free Up Storage</h1>
            <p>Delete old tracking-number images to reclaim disk space. Tracking records are kept — only their attached photos are removed.</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <div class="card">
            <div class="card-header">
                <h3>🧹 Old Tracking Images Cleanup</h3>
            </div>
            <div class="card-body">
                <div class="notice notice-warning">
                    <p><strong>Safe by default:</strong> Click <em>Preview</em> first to see exactly how many images and how much space would be freed. Nothing is deleted until you check the confirmation box and click <em>Delete Now</em>.</p>
                </div>

                <div class="cleanup-form">
                    <div class="form-row">
                        <label for="cleanup-user">Scope:</label>
                        <select id="cleanup-user">
                            <option value="0">All users</option>
                            <?php
                            global $wpdb;
                            $users = $wpdb->get_results("SELECT DISTINCT username FROM {$wpdb->prefix}ybt_tracking WHERE username IS NOT NULL AND username != '' ORDER BY username");
                            foreach ($users as $u) {
                                echo '<option value="' . esc_attr($u->username) . '">' . esc_html($u->username) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <label for="cleanup-days">Only images on items older than:</label>
                        <select id="cleanup-days">
                            <option value="30">30 days</option>
                            <option value="90" selected>90 days</option>
                            <option value="180">6 months</option>
                            <option value="365">1 year</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="button button-secondary" id="cleanup-preview-btn">
                            <i class="fas fa-eye"></i> Preview
                        </button>
                    </div>

                    <div id="cleanup-result" class="cleanup-result" style="display:none;"></div>

                    <div class="cleanup-confirm" id="cleanup-confirm" style="display:none;">
                        <label>
                            <input type="checkbox" id="cleanup-confirm-check">
                            I understand this will permanently delete the previewed images from disk.
                        </label>
                        <button type="button" class="button button-primary button-large" id="cleanup-execute-btn" disabled>
                            <i class="fas fa-trash"></i> Delete Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-storage-cleanup.js and enqueued via wp_enqueue_script -->

<style>
.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-primary-cyan) 100%);
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 20px;
    color: white;
    box-shadow: 0 4px 20px rgba(11, 122, 112, 0.3);
}
.ybt-hero-content h1 { margin: 0; font-size: 28px; font-weight: 600; display: flex; align-items: center; gap: 12px; }
.ybt-hero-content p { margin: 8px 0 0; opacity: 0.9; font-size: 14px; }

.ybt-admin-container .card {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    margin-bottom: 20px;
    overflow: hidden;
}
.card-header { background: linear-gradient(135deg, var(--ybt-primary) 0%, #0b7e73 100%); color: white; padding: 15px 20px; }
.card-body { padding: 20px; }

.cleanup-form .form-row { display: flex; align-items: center; gap: 15px; margin-bottom: 18px; flex-wrap: wrap; }
.cleanup-form label { font-weight: 500; min-width: 200px; }
.cleanup-form select { padding: 8px 12px; border-radius: 6px; border: 1px solid #ddd; min-width: 220px; }

.form-actions { margin: 10px 0 20px; }

.cleanup-result {
    background: #f4f8f9;
    border: 1px solid #d4e6e8;
    border-radius: 8px;
    padding: 18px;
    margin: 15px 0;
}
.cleanup-result .stat-grid { display: flex; gap: 25px; flex-wrap: wrap; margin-top: 10px; }
.cleanup-result .stat { text-align: center; }
.cleanup-result .stat .num { font-size: 26px; font-weight: 700; color: var(--ybt-primary); }
.cleanup-result .stat .lbl { font-size: 12px; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
.cleanup-result .msg { margin-top: 12px; font-weight: 600; }

.cleanup-confirm {
    background: var(--ybt-warning-bg, #fff8e1);
    border: 1px solid var(--ybt-warning-border, #ffe082);
    padding: 15px;
    margin-top: 15px;
    border-radius: 8px;
}
.cleanup-confirm label { font-weight: bold; display: block; margin-bottom: 12px; }
.button-primary { background: #c82333 !important; border-color: #c82333 !important; }
.button-primary:hover { background: #a71d2a !important; border-color: #a71d2a !important; }
#cleanup-execute-btn:disabled { opacity: 0.5; cursor: not-allowed; }
</style>

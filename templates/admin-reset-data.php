<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}
?>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-content">
            <h1><i class="fas fa-exclamation-triangle"></i> Reset Data</h1>
            <p>Manage data reset options for the YBT Packer Service</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <div class="card">
            <div class="card-header">
                <h3>⚠️ Danger Zone</h3>
            </div>
            <div class="card-body">
                <div class="notice notice-error">
                    <p><strong>WARNING:</strong> This action will permanently delete ALL data from the YBT Packer Service plugin. This cannot be undone!</p>
                </div>

                <h4>What will be deleted:</h4>
                <ul>
                    <li>All tracking numbers and their data</li>
                    <li>All admin messages</li>
                    <li>All chat conversations</li>
                    <li>All carton information</li>
                    <li>All payment settings</li>
                    <li>All batch payment records</li>
                    <li>All warehouse settings</li>
                </ul>

                <div class="reset-confirmation">
                    <label>
                        <input type="checkbox" id="confirm-reset">
                        I understand this action cannot be undone and will delete all data
                    </label>
                </div>

                <button type="button" class="button button-primary button-large" id="reset-data-btn" disabled>
                    Reset All Data
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Reset User Data</h3>
            </div>
            <div class="card-body">
                <p>Reset data for a specific user only.</p>

                <div class="user-reset-form">
                    <label for="reset-user">Select User:</label>
                    <select id="reset-user">
                        <option value="">Choose a user...</option>
                        <?php
                        global $wpdb;
                        $users = $wpdb->get_results("SELECT DISTINCT username FROM {$wpdb->prefix}ybt_tracking WHERE username IS NOT NULL ORDER BY username");
                        foreach ($users as $user) {
                            echo '<option value="' . esc_attr($user->username) . '">' . esc_html($user->username) . '</option>';
                        }
                        ?>
                    </select>

                    <button type="button" class="button button-secondary" id="reset-user-btn" disabled>
                        Reset User Data
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-reset.js and enqueued via wp_enqueue_script -->

<style>
.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-primary-cyan) 100%);
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 20px;
    color: white;
    box-shadow: 0 4px 20px rgba(11, 122, 112, 0.3);
}

.ybt-hero-content h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
}

.ybt-hero-content p {
    margin: 8px 0 0;
    opacity: 0.9;
    font-size: 14px;
}

.ybt-admin-container .card {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    margin-bottom: 20px;
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, var(--ybt-danger) 0%, #c82333 100%);
    color: white;
    padding: 15px 20px;
    border-bottom: none;
}

.card-body {
    padding: 20px;
}

.reset-confirmation {
    background: var(--ybt-warning-bg);
    border: 1px solid var(--ybt-warning-border);
    padding: 15px;
    margin: 20px 0;
    border-radius: 8px;
}

.reset-confirmation label {
    font-weight: bold;
    color: var(--ybt-warning-text);
}

#reset-data-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.button-primary {
    background: var(--ybt-primary) !important;
    border-color: var(--ybt-primary) !important;
}

.button-primary:hover {
    background: #0b7e73 !important;
    border-color: #0b7e73 !important;
}

.user-reset-form {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.user-reset-form label {
    font-weight: 500;
}

.user-reset-form select {
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid #ddd;
    min-width: 250px;
}
</style>
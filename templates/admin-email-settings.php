<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

$from_email = get_option('ybt_email_from_email', get_option('admin_email'));
$from_name = get_option('ybt_email_from_name', 'YBT Packer Service');
$notifications_enabled = get_option('ybt_email_notifications_enabled', 1);
?>

<style>
.ybt-admin-wrapper {
    max-width: 900px;
    margin: var(--ybt-space-5) auto 0;
    font-family: var(--ybt-font);
}

.ybt-hero-header {
    background: var(--ybt-gradient-header);
    border-radius: var(--ybt-radius-lg);
    padding: var(--ybt-space-10) var(--ybt-space-8);
    margin-bottom: var(--ybt-space-6);
    color: var(--ybt-text-inverse);
    display: flex;
    align-items: center;
    gap: var(--ybt-space-5);
    box-shadow: var(--ybt-shadow-primary);
    backdrop-filter: blur(10px);
}

.ybt-hero-header .ybt-hero-icon {
    width: 56px;
    height: 56px;
    background: var(--ybt-glass-bg-light);
    border-radius: var(--ybt-radius);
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
    background: var(--ybt-glass-bg);
    border: 1px solid var(--ybt-glass-border-strong);
    border-radius: var(--ybt-radius);
    box-shadow: var(--ybt-shadow-glass);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    margin-bottom: var(--ybt-space-5);
    overflow: hidden;
}

.ybt-card-glass .card-header {
    padding: var(--ybt-space-5) var(--ybt-space-6);
    border-bottom: 1px solid var(--ybt-primary-muted);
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
    padding: var(--ybt-space-6);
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
    padding: var(--ybt-space-3) var(--ybt-space-4);
    border: 1px solid var(--ybt-border);
    border-radius: var(--ybt-radius-sm);
    background: var(--ybt-bg-input);
    color: var(--ybt-text-primary);
    font-size: 14px;
    transition: var(--ybt-transition-fast);
    box-sizing: border-box;
}

.ybt-card-glass .form-table input[type="text"]:focus,
.ybt-card-glass .form-table input[type="email"]:focus,
.ybt-card-glass .form-table textarea:focus {
    border-color: var(--ybt-border-focus);
    box-shadow: 0 0 0 3px var(--ybt-primary-muted);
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

.ybt-card-glass .form-table .description {
    color: var(--ybt-text-muted);
    font-size: 12px;
    margin-top: 4px;
}

.ybt-card-glass .submit {
    padding-top: 10px;
}

.ybt-card-glass .submit .button-primary,
.ybt-btn-primary {
    background: var(--ybt-gradient-primary) !important;
    color: var(--ybt-text-inverse) !important;
    border: none !important;
    border-radius: var(--ybt-radius-sm) !important;
    padding: var(--ybt-space-3) var(--ybt-space-6) !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    cursor: pointer;
    box-shadow: var(--ybt-shadow-primary);
    transition: var(--ybt-transition-fast);
}

.ybt-card-glass .submit .button-primary:hover,
.ybt-btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: var(--ybt-shadow-colored);
}

.ybt-card-glass .submit .button-primary:active,
.ybt-btn-primary:active {
    transform: translateY(0);
}

.ybt-card-glass .card-body h4 {
    color: var(--ybt-text-primary);
    margin: var(--ybt-space-4) 0 var(--ybt-space-2);
}

.ybt-card-glass .card-body h4:first-child {
    margin-top: 0;
}

.ybt-card-glass .card-body ul {
    margin: 0 0 16px;
    padding-left: 20px;
}

.ybt-card-glass .card-body li {
    color: var(--ybt-text-secondary);
    font-size: 14px;
    line-height: 1.8;
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon"><i class="fas fa-envelope"></i></div>
        <div>
            <h1>Email Settings</h1>
            <p>Configure email notification preferences and sender details.</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <div class="ybt-card-glass">
            <div class="card-header">
                <h3><i class="fas fa-cog" style="color:var(--ybt-gold);margin-right:6px;"></i> Email Notification Configuration</h3>
            </div>
            <div class="card-body">
                <form id="email-settings-form">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="enable_notifications">Enable Email Notifications</label>
                            </th>
                            <td>
                                <label><input type="checkbox" id="enable_notifications" name="enable_notifications" <?php checked($notifications_enabled, 1); ?>> Enable automatic email notifications for status updates</label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="from_email">From Email</label>
                            </th>
                            <td>
                                <input type="email" id="from_email" name="from_email" value="<?php echo esc_attr($from_email); ?>" class="regular-text" required>
                                <p class="description">Email address that notifications will be sent from</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="from_name">From Name</label>
                            </th>
                            <td>
                                <input type="text" id="from_name" name="from_name" value="<?php echo esc_attr($from_name); ?>" class="regular-text" required>
                                <p class="description">Name that will appear as the sender</p>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="submit" class="button button-primary">Save Email Settings</button>
                    </p>
                </form>
            </div>
        </div>

        <div class="ybt-card-glass">
            <div class="card-header">
                <h3><i class="fas fa-info-circle" style="color:var(--ybt-primary);margin-right:6px;"></i> Email Notification Information</h3>
            </div>
            <div class="card-body">
                <h4>When are emails sent?</h4>
                <ul>
                    <li>When parcel status changes from "Not Received" to "Received"</li>
                    <li>When parcel status changes from "Received" to "Packed"</li>
                    <li>When parcel status changes from "Packed" to "Completed"</li>
                </ul>

                <h4>Email Content:</h4>
                <ul>
                    <li>Personalized greeting with user's name</li>
                    <li>Tracking number and new status</li>
                    <li>Professional HTML formatted message</li>
                </ul>

                <h4>Requirements:</h4>
                <ul>
                    <li>Users must have valid email addresses in their profiles</li>
                    <li>WordPress mail function must be properly configured</li>
                    <li>Email notifications must be enabled above</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-email-settings.js and enqueued via wp_enqueue_script -->
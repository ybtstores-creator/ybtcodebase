<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

global $wpdb;

$messages = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}ybt_admin_messages ORDER BY date_created DESC");
?>

<div class="wrap ybt-admin-wrapper">
    <!-- Hero Header with Glassmorphism -->
    <div class="ybt-hero-header">
        <div class="ybt-hero-content">
            <i class="fas fa-envelope-open-text"></i>
            <h1>Messages</h1>
        </div>
    </div>

    <div class="ybt-admin-container">
        <!-- Popup Alert Management -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Site-Wide Popup Alert</h3>
            </div>
            <div class="card-body">
                <form id="popup-settings-form" enctype="multipart/form-data">
                    <div style="margin-bottom:15px;">
                        <label><input type="checkbox" id="popup-enabled" <?php echo get_option('ybt_popup_enabled') ? 'checked' : ''; ?>> Enable Popup</label>
                    </div>
                    <textarea id="popup-message" placeholder="Enter popup message..." rows="4" style="width:100%;margin-bottom:10px;"><?php echo esc_textarea(get_option('ybt_popup_message')); ?></textarea>
                    <input type="text" id="popup-url" placeholder="Video/File URL (optional - YouTube, PDF, images, etc.)" style="width:100%;margin-bottom:10px;padding:8px;" value="<?php echo esc_attr(get_option('ybt_popup_url')); ?>">
                    <input type="file" id="popup-image" accept="image/*" style="width:100%;margin-bottom:10px;padding:8px;">
                    <?php if (get_option('ybt_popup_image')): ?>
                        <div style="margin-bottom:10px;">
                            <img src="<?php echo esc_url(get_option('ybt_popup_image')); ?>" style="max-width:200px;">
                            <button type="button" id="remove-popup-image" class="button">Remove Image</button>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="button button-primary">Save Popup Settings</button>
                </form>
            </div>
        </div>

        <!-- Add Message -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Send Message to All Users</h3>
            </div>
            <div class="card-body">
                <form id="add-message-form" enctype="multipart/form-data">
                    <textarea id="message-text" placeholder="Enter your message..." rows="4" style="width: 100%; margin-bottom: 10px;"></textarea>
                    <input type="text" id="video-url" placeholder="Video/File URL (optional - YouTube, PDF, images, etc.)" style="width: 100%; margin-bottom: 10px; padding: 8px;" />
                    <input type="file" id="message-image" accept="image/*" style="width: 100%; margin-bottom: 10px; padding: 8px;" />
                    <small style="display: block; margin-bottom: 10px; color: var(--ybt-text-secondary);">Upload an image to display with the message (optional)</small>
                    <button type="submit" class="button button-primary">Send Message</button>
                </form>
            </div>
        </div>

        <!-- Messages List -->
        <div class="card">
            <div class="card-header">
                <h3>Active Messages (<?php echo count($messages); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if ($messages): ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Message</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr data-id="<?php echo esc_attr($message->id); ?>">
                                    <td>
                                        <?php echo esc_html($message->message); ?>
                                        <?php if (!empty($message->video_url)): ?>
                                            <br><small>📎 <a href="<?php echo esc_url($message->video_url); ?>" target="_blank" style="color: var(--ybt-primary); text-decoration: none; font-weight: 500;">View Attachment</a></small>
                                        <?php endif; ?>
                                        <?php if (!empty($message->image_url)): ?>
                                            <br><img src="<?php echo esc_url($message->image_url); ?>" style="max-width: 100px; margin-top: 5px;">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($message->date_created)); ?></td>
                                    <td>
                                        <button class="button button-small delete-message" data-id="<?php echo esc_attr($message->id); ?>">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No messages found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-messages.js and enqueued via wp_enqueue_script -->

<style>
.ybt-admin-wrapper {
    padding: 0;
}

.ybt-hero-header {
    background: var(--ybt-gradient-header);
    margin: -20px -20px 20px -20px;
    padding: var(--ybt-space-10) var(--ybt-space-8);
    text-align: center;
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
    background: var(--ybt-msg-glass-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--ybt-msg-glass-border);
}

.ybt-hero-content {
    position: relative;
    z-index: 1;
    color: var(--ybt-text-inverse);
}

.ybt-hero-content i {
    font-size: 3rem;
    margin-bottom: var(--ybt-space-4);
    display: block;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
}

.ybt-hero-content h1 {
    margin: 0;
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--ybt-text-inverse);
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
}

.ybt-admin-container {
    padding: 0 10px;
}

.card {
    border: none;
    border-radius: var(--ybt-radius);
    background: var(--ybt-msg-glass-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--ybt-msg-glass-border);
    box-shadow: 0 8px 32px 0 var(--ybt-msg-glass-shadow);
    margin-bottom: var(--ybt-space-5);
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, var(--ybt-primary), var(--ybt-gold));
    color: white;
    border-radius: var(--ybt-radius) var(--ybt-radius) 0 0;
    padding: var(--ybt-space-4) var(--ybt-space-5);
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.card-header h3 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--ybt-text-inverse);
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.card-body {
    padding: var(--ybt-space-5);
    background: rgba(255, 255, 255, 0.05);
}

.mb-4 {
    margin-bottom: 1.5rem;
}

/* Button styling for glassmorphism */
.button {
    transition: var(--ybt-transition);
}

.button-primary {
    background: var(--ybt-primary) !important;
    border-color: var(--ybt-primary) !important;
    color: var(--ybt-text-inverse) !important;
}

.button-primary:hover {
    background: var(--ybt-primary-dark) !important;
    border-color: var(--ybt-primary-dark) !important;
}

/* Table styling */
.wp-list-table {
    border-collapse: collapse;
    width: 100%;
}

.wp-list-table th,
.wp-list-table td {
    padding: var(--ybt-space-3) var(--ybt-space-4);
    text-align: left;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.wp-list-table tr:hover {
    background: rgba(255, 255, 255, 0.05);
}

/* Input styling */
input[type="text"],
input[type="file"],
textarea {
    background: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid var(--ybt-msg-glass-border) !important;
    border-radius: var(--ybt-radius-sm) !important;
    color: var(--ybt-text-primary) !important;
    padding: var(--ybt-space-3) !important;
}

input[type="text"]:focus,
textarea:focus {
    border-color: var(--ybt-primary) !important;
    box-shadow: 0 0 0 2px var(--ybt-primary-muted) !important;
    outline: none !important;
}

/* Checkbox and label styling */
label {
    color: var(--ybt-text-primary);
    font-weight: 500;
}

/* Small text styling */
small {
    color: var(--ybt-text-secondary);
    font-style: italic;
}
</style>
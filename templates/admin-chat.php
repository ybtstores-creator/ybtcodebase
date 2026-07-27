<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'ybt-packer-service'));
}
?>

<?php wp_enqueue_style('dashicons'); ?>
<?php wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1'); ?>

<style>
.ybt-admin-wrapper {
    max-width: 1100px;
    margin: var(--ybt-space-5) auto;
    font-family: var(--ybt-font);
    color: var(--ybt-text-primary);
}

.ybt-hero-header {
    background: var(--ybt-gradient-header);
    border-radius: var(--ybt-radius-lg);
    padding: var(--ybt-space-8) var(--ybt-space-9);
    margin-bottom: var(--ybt-space-7);
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: var(--ybt-shadow-primary);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    position: relative;
    overflow: hidden;
}

.ybt-hero-header::before {
    content: '';
    position: absolute;
    top: -40%;
    right: -10%;
    width: 260px;
    height: 260px;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-header::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 20%;
    width: 180px;
    height: 180px;
    background: rgba(212, 168, 67, 0.12);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-icon {
    width: 52px;
    height: 52px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: var(--ybt-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: var(--ybt-text-inverse);
    flex-shrink: 0;
    position: relative;
    z-index: 1;
    backdrop-filter: blur(8px);
}

.ybt-hero-content {
    position: relative;
    z-index: 1;
}

.ybt-hero-content h1 {
    margin: 0;
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--ybt-text-inverse);
    letter-spacing: -0.3px;
}

.ybt-hero-content p {
    margin: 4px 0 0;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.82);
}

.ybt-admin-container {
    position: relative;
}

.ybt-admin-container .card {
    border: none;
    border-radius: 16px;
    background: var(--ybt-chat-bg);
    border: 1px solid var(--ybt-chat-border);
    box-shadow: var(--ybt-shadow-glass);
    overflow: hidden;
}

.ybt-admin-container .card-header {
    background: linear-gradient(135deg, rgba(var(--ybt-primary-rgb), 0.9), rgba(var(--ybt-cyan-rgb), 0.9));
    color: var(--ybt-text-inverse);
    border-radius: var(--ybt-radius-lg) var(--ybt-radius-lg) 0 0;
    padding: var(--ybt-space-4) var(--ybt-space-6);
    backdrop-filter: blur(8px);
}

.ybt-admin-container .card-header h3 {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 600;
}

.ybt-admin-container .card-body {
    padding: var(--ybt-space-5) var(--ybt-space-6);
}

.user-item {
    padding: 10px 12px;
    border: 1px solid var(--ybt-border);
    margin-bottom: 5px;
    border-radius: var(--ybt-radius-sm);
    cursor: pointer;
    transition: var(--ybt-transition-fast);
    background: var(--ybt-glass-bg);
    backdrop-filter: blur(6px);
}

.user-item:hover {
    background: rgba(var(--ybt-primary-rgb), 0.08);
    border-color: rgba(var(--ybt-primary-rgb), 0.3);
}

.user-item.active {
    background: var(--ybt-gradient-header);
    color: var(--ybt-text-inverse);
    border-color: transparent;
    box-shadow: var(--ybt-shadow-primary);
}

.unread-badge {
    background: var(--ybt-gold);
    color: var(--ybt-text-inverse);
    font-size: 10px;
    padding: 2px 7px;
    border-radius: 10px;
    font-weight: 700;
}

.user-item.has-unread {
    border-left: 4px solid var(--ybt-gold);
}

#chat-header {
    background: var(--ybt-chat-bg);
    backdrop-filter: var(--ybt-glass-blur);
    border: 1px solid var(--ybt-chat-border);
    border-radius: var(--ybt-radius-sm);
}

#chat-messages {
    background: var(--ybt-primary-muted);
    border: 1px solid var(--ybt-chat-border);
    border-radius: var(--ybt-radius);
    backdrop-filter: var(--ybt-glass-blur);
}

#chat-input-container {
    background: var(--ybt-chat-bg);
    border: 1px solid var(--ybt-chat-border);
    backdrop-filter: var(--ybt-glass-blur);
    box-shadow: var(--ybt-shadow);
}

#send-chat {
    background: var(--ybt-primary) !important;
    transition: var(--ybt-transition-fast);
}

#send-chat:hover:not(:disabled) {
    background: var(--ybt-cyan) !important;
    transform: scale(1.08);
}

#user-search {
    background: var(--ybt-bg-input) !important;
    border: 1px solid var(--ybt-border) !important;
    border-radius: var(--ybt-radius-sm) !important;
    backdrop-filter: var(--ybt-glass-blur);
}

#user-search:focus {
    border-color: var(--ybt-primary) !important;
    box-shadow: 0 0 0 2px var(--ybt-primary-muted);
}

.text-muted {
    color: var(--ybt-text-muted) !important;
}

@media (max-width: 768px) {
    .ybt-admin-container .card-body > div {
        flex-direction: column !important;
        height: auto !important;
    }

    .ybt-admin-container .card-body > div > div:first-child {
        width: 100% !important;
        border-right: none !important;
        border-bottom: 1px solid var(--ybt-border);
        padding-right: 0 !important;
        padding-bottom: 15px;
        margin-bottom: 15px;
    }

    #user-list {
        height: 200px !important;
    }

    #chat-messages {
        height: 300px !important;
    }
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon">
            <i class="fa-solid fa-comments"></i>
        </div>
        <div class="ybt-hero-content">
            <h1>Support Chat</h1>
            <p>Respond to user messages in real time</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <div class="card">
            <div class="card-header">
                <h3>Live Chat</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; gap: 15px; height: 500px;">
                    <!-- User List -->
                    <div style="width: 250px; border-right: 1px solid var(--ybt-input-border); padding-right: 15px;">
                        <h4 style="margin-bottom: 10px; font-size: 14px; color: var(--ybt-text);">Users</h4>
                        <div style="margin-bottom: 10px;">
                            <input type="text" id="user-search" placeholder="Search users..." style="width: 100%; padding: 8px 10px; border: 1px solid var(--ybt-input-border); border-radius: 8px; font-size: 12px; margin-bottom: 5px; background: var(--ybt-input-bg); backdrop-filter: blur(6px); color: var(--ybt-text);">
                            <button id="show-all-users" class="button button-secondary" style="width: 100%; font-size: 12px; border-radius: 8px;">Show All Users</button>
                        </div>
                        <div id="user-list" style="height: 320px; overflow-y: auto;"></div>
                    </div>

                    <!-- Chat Area -->
                    <div style="flex: 1;">
                        <div id="chat-header" style="padding: 10px 14px; background: var(--ybt-glass-bg); backdrop-filter: blur(8px); border: 1px solid var(--ybt-glass-border); margin-bottom: 10px; border-radius: 10px; font-weight: bold; color: var(--ybt-text);">Select a user to chat</div>
                        <div id="chat-messages" style="height: 320px; overflow-y: auto; padding: 15px; margin-bottom: 15px; background: linear-gradient(135deg, rgba(var(--ybt-primary-rgb), 0.04), rgba(var(--ybt-cyan-rgb), 0.04)); border: 1px solid var(--ybt-glass-border); border-radius: 12px;"></div>

                        <div style="background: var(--ybt-input-bg); border: 1px solid var(--ybt-input-border); border-radius: 25px; padding: 5px 15px; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06); backdrop-filter: blur(10px);" id="chat-input-container">
                            <textarea id="chat-input" placeholder="Type a message..." style="border: none; outline: none; flex: 1; padding: 8px 0; font-size: 14px; resize: none; max-height: 80px; background: transparent; color: var(--ybt-text);" rows="1" disabled></textarea>
                            <input type="file" id="chat-file" style="display: none;" accept="image/*,.pdf,.webp,.gif">
                            <button id="attach-btn" style="border: none; background: none; color: var(--ybt-text-muted); font-size: 18px; cursor: pointer;">
                                <span class="dashicons dashicons-paperclip"></span>
                            </button>
                            <button id="send-chat" style="border: none; background: var(--ybt-primary); color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;" disabled>
                                <span class="dashicons dashicons-arrow-right-alt2"></span>
                            </button>
                        </div>
                        <div id="admin-file-preview" style="margin-top: 5px; display: none;">
                            <small class="text-muted" id="admin-file-name"></small>
                            <button id="admin-remove-file" style="border: none; background: none; color: var(--ybt-danger); margin-left: 10px; cursor: pointer;">×</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-chat.js and enqueued via wp_enqueue_script -->

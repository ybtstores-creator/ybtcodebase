<?php
if (!defined('ABSPATH')) exit;

if (!is_user_logged_in()) {
    echo '<div class="alert alert-warning">Please login to access support chat.</div>';
    return;
}

$current_user = wp_get_current_user();

// ====== DASHBOARD SETTINGS ======
add_action('wp_head', function() {
    echo '<style>
        #wpadminbar { display: none !important; }
        body.admin-bar { margin-top: 0 !important; padding-top: 0 !important; }
        html { margin-top: 0 !important; }
    </style>';
    // NOTE: CSP is set globally via send_headers in ybt-packer-service.php
}, 1);

// Load modern navbar
require_once YBT_PLUGIN_PATH . 'templates/components/dashboard-navbar-modern.php';
render_dashboard_navbar($current_user);

wp_enqueue_style('ybt-chat-style', YBT_PLUGIN_URL . 'assets/chat-style.css', array(), '1.0.0');
?>

<a href="#chat-message-input" class="ybt-skip-link">Skip to chat</a>
<main id="main-content">
<div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="ybt-chat-container glass-card">
    <div class="ybt-chat-main">
        <div class="ybt-chat-header">
            <div class="ybt-chat-header-info">
                <div class="ybt-chat-avatar">A</div>
                <div class="ybt-chat-header-text">
                    <h4>Support Team</h4>
                    <p><i class="fas fa-circle" style="color: #10b981; font-size: 8px;"></i> Online</p>
                </div>
            </div>
        </div>

        <div class="ybt-chat-messages" id="ybt-chat-messages" aria-label="Chat messages">
            <div class="ybt-chat-empty">
                <i class="fas fa-comments"></i>
                <h3>Start a conversation</h3>
                <p>Send a message to our support team</p>
            </div>
        </div>

        <div class="ybt-chat-input-area">
            <div id="file-preview" class="ybt-file-preview" style="display:none;">
                <i class="fas fa-file-image"></i>
                <span id="filename"></span>
                <button type="button" class="ybt-file-preview-remove" id="remove-file">×</button>
            </div>
            <form id="ybt-chat-form" enctype="multipart/form-data">
                <div class="ybt-chat-input-wrapper">
                    <button type="button" class="ybt-chat-btn ybt-chat-btn-attach" id="btn-attach" aria-label="Attach a file">
                        <i class="fas fa-paperclip" aria-hidden="true"></i>
                    </button>
                    <input type="file" id="chat-file-input" name="chat_file" accept="image/*" style="display:none;" aria-label="Choose an image to attach">
                    <textarea class="ybt-chat-input" name="message" id="chat-message-input" placeholder="Type a message..." rows="1" aria-label="Type a message to support"></textarea>
                    <button type="submit" class="ybt-chat-btn ybt-chat-btn-send" id="btn-send" aria-label="Send message">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
        <div id="chat-announce" class="visually-hidden" aria-live="polite" role="status"></div>
        </div> <!-- .ybt-chat-container -->
    </div> <!-- .container -->
</div> <!-- .ybt-dashboard-wrapper -->
</main>



<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
// ybt_ajax safety fallback
if (typeof ybt_ajax === 'undefined') {
    window.ybt_ajax = {
        nonce: '<?php echo esc_js(wp_create_nonce("ybt_nonce")); ?>',
        ajax_url: '<?php echo admin_url("admin-ajax.php"); ?>'
    };
}

jQuery(document).ready(function($) {
    const chatContainer = $('#ybt-chat-messages');
    const chatForm = $('#ybt-chat-form');
    const fileInput = $('#chat-file-input');

    let lastMessageCount = 0;
    let currentScrollPos = 0;

    // Save scroll position before update
    function saveScrollPosition() {
        currentScrollPos = chatContainer.scrollTop();
    }

    // Restore scroll position after update
    function restoreScrollPosition() {
        chatContainer.scrollTop(currentScrollPos);
    }

    // Fetch Messages
    function loadMessages() {
        saveScrollPosition();

        $.post(ybt_ajax.ajax_url, {
            action: 'ybt_get_user_chat',
            nonce: ybt_ajax.nonce
        }, function(response) {
            if (response.success) {
                let html = '';

                if (response.data.length === 0) {
                    html = '<div class="ybt-chat-empty"><i class="fas fa-comments"></i><h3>Start a conversation</h3><p>Send a message to our support team</p></div>';
                } else {
                    response.data.forEach(msg => {
                        const isUser = (msg.is_admin == 0);
                        const msgClass = isUser ? 'sent' : 'received';
                        const time = new Date(msg.date_created).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                        const initial = isUser ? '<?php echo substr($current_user->display_name, 0, 1); ?>' : 'A';

                        html += `<div class="ybt-message ${msgClass}">
                            <div class="ybt-message-avatar">${initial}</div>
                            <div class="ybt-message-content">
                                <div class="ybt-message-bubble">
                                    ${msg.message ? `<p class="ybt-message-text">${msg.message.replace(/\n/g, '<br>')}</p>` : ''}
                                    ${msg.attachment ? `<img src="${msg.attachment}" class="ybt-message-image" data-action="open-link" data-href="${msg.attachment}" target="_blank">` : ''}
                                </div>
                                <span class="ybt-message-time">${time}</span>
                            </div>
                        </div>`;
                    });
                }

                const isFirstLoad = chatContainer.html().indexOf('Loading') !== -1;

                chatContainer.html(html);

                // Only scroll to bottom on first load
                if (isFirstLoad) {
                    chatContainer.scrollTop(chatContainer[0].scrollHeight);
                } else {
                    // Keep user's scroll position
                    restoreScrollPosition();
                }

                lastMessageCount = response.data.length;
            }
        });
    }

    // Initial Load only - no auto-refresh
    loadMessages();

    // File Attachment UI
    $('#btn-attach').click(function() { fileInput.click(); });

    fileInput.change(function() {
        if (this.files.length > 0) {
            $('#filename').text(this.files[0].name);
            $('#file-preview').show();
            $('#chat-message-input').focus();
        }
    });

    $('#remove-file').click(function(e) {
        e.preventDefault();
        fileInput.val('');
        $('#file-preview').hide();
    });

    // Send Message
    chatForm.submit(function(e) {
        e.preventDefault();

        const message = $('#chat-message-input').val().trim();
        const hasFile = fileInput[0].files.length > 0;

        if (!message && !hasFile) return;

        const btn = $('#btn-send');
        const originalIcon = btn.html();

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        const formData = new FormData(this);
        formData.append('action', 'ybt_send_chat');
        formData.append('nonce', ybt_ajax.nonce);

        $.ajax({
            url: ybt_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                btn.prop('disabled', false).html(originalIcon);
                if (response.success) {
                    $('#chat-message-input').val('');
                    fileInput.val('');
                    $('#file-preview').hide();
                    loadMessages(); // Instant refresh
                } else {
                    $('#chat-alert').text(response.data || 'Failed to send').show().delay(3000).fadeOut();
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalIcon);
                $('#chat-alert').text('Network error. Try again.').show().delay(3000).fadeOut();
            }
        });
    });
});
</script>

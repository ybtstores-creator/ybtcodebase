/**
 * YBT Packer — Admin Chat page logic
 * Extracted from admin-chat.php inline <script> block.
 *
 * Handles: user list, chat messaging, file attachments, notifications.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            user_nonce: '',
            ajax_url: typeof ajaxurl !== 'undefined' ? ajaxurl : ''
        };
    }

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (u) {
        return u ? String(u).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    var CHAT_MAX_FILE_SIZE = 5 * 1024 * 1024;

    function validateChatFileSize(file) {
        if (!file) return null;
        if (file.size > CHAT_MAX_FILE_SIZE) {
            var mb = (file.size / (1024 * 1024)).toFixed(1);
            return 'Attachment is ' + mb + 'MB, but the maximum allowed is 5MB. Please use a smaller file.';
        }
        return null;
    }

    var selectedUserId = null;
    var lastChatMessageCount = 0;
    var sending = false;
    var showingAllUsers = false;

    if ('Notification' in window && Notification.permission !== 'granted') {
        Notification.requestPermission();
    }

    loadUsers();

    // --- Show All Users toggle ---
    $(document).on('click', '#show-all-users', function () {
        if (showingAllUsers) {
            showingAllUsers = false;
            $(this).text('Show All Users').removeClass('button-primary').addClass('button-secondary');
            loadUsers();
        } else {
            showingAllUsers = true;
            $(this).text('Show Active Chats').removeClass('button-secondary').addClass('button-primary');
            loadAllUsers();
        }
    });

    // --- Search users ---
    $(document).on('input', '#user-search', function () {
        var search = $(this).val().toLowerCase();
        $('.user-item').each(function () {
            var username = String($(this).data('username')).toLowerCase();
            $(this).toggle(username.indexOf(search) !== -1);
        });
    });

    // --- Send message ---
    $(document).on('click', '#send-chat', sendMessage);
    $(document).on('keypress', '#chat-input', function (e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    $(document).on('input', '#chat-input', function () {
        this.style.height = 'auto';
        this.style.height = this.scrollHeight + 'px';
    });

    // --- File attachment ---
    $(document).on('click', '#attach-btn', function () {
        $('#chat-file').click();
    });

    $(document).on('change', '#chat-file', function () {
        var file = this.files[0];
        if (file) {
            var error = validateChatFileSize(file);
            if (error) {
                alert(error);
                $(this).val('');
                $('#admin-file-preview').hide();
                return;
            }
            var mb = (file.size / (1024 * 1024)).toFixed(1);
            $('#admin-file-name').text(file.name + ' (' + mb + ' MB)');
            $('#admin-file-preview').show();
        }
    });

    $(document).on('click', '#admin-remove-file', function () {
        $('#chat-file').val('');
        $('#admin-file-preview').hide();
    });

    // --- Load users ---
    function loadUsers() {
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_get_chat_users',
                nonce: ybt_admin.user_nonce
            },
            success: function (response) {
                if (response.success && response.data) {
                    var html = '';
                    response.data.forEach(function (user) {
                        var isActive = selectedUserId == user.user_id;
                        var safeUsername = escapeHtml(user.username);
                        var msgCount = parseInt(user.message_count || 0);
                        var unreadCount = parseInt(user.unread_count || 0);
                        html += '<div class="user-item ' + (isActive ? 'active' : '') + ' ' + (unreadCount > 0 ? 'has-unread' : '') + '" data-user-id="' + parseInt(user.user_id) + '" data-username="' + safeUsername + '">' +
                            '<div style="display: flex; justify-content: space-between; align-items: center;">' +
                            '<div style="font-weight: bold;">' + safeUsername + '</div>' +
                            (unreadCount > 0 ? '<span class="unread-badge">' + unreadCount + '</span>' : '') +
                            '</div>' +
                            '<div style="font-size: 11px; opacity: 0.8;">' + msgCount + ' messages</div>' +
                            '</div>';
                    });
                    $('#user-list').html(html || '<p class="p-2 text-muted">No active chats.</p>');
                    if (selectedUserId) loadUserChat(selectedUserId);
                }
            },
            error: function () { if (typeof console !== 'undefined') console.error('Failed to load users.'); }
        });
    }

    function loadAllUsers() {
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_get_all_users',
                nonce: ybt_admin.nonce
            },
            success: function (response) {
                if (response.success && response.data) {
                    var html = '';
                    response.data.forEach(function (user) {
                        var isActive = selectedUserId == user.ID;
                        var safeLogin = escapeHtml(user.user_login);
                        html += '<div class="user-item ' + (isActive ? 'active' : '') + '" data-user-id="' + parseInt(user.ID) + '" data-username="' + safeLogin + '">' +
                            '<div style="font-weight: bold;">' + safeLogin + '</div>' +
                            '<div style="font-size: 12px; opacity: 0.8;">Start new chat</div>' +
                            '</div>';
                    });
                    $('#user-list').html(html);
                }
            }
        });
    }

    // --- Select user ---
    $(document).on('click', '.user-item', function () {
        selectedUserId = parseInt($(this).data('user-id'));
        var username = $(this).data('username');
        if (!selectedUserId || isNaN(selectedUserId)) return;

        $('.user-item').removeClass('active');
        $(this).addClass('active');
        $('#chat-header').text('Chat with ' + username);
        $('#chat-input, #send-chat').prop('disabled', false);
        loadUserChat(selectedUserId);
    });

    // --- Send message ---
    function sendMessage() {
        if (!selectedUserId || sending) return;
        var message = $('#chat-input').val().trim();
        var fileInput = $('#chat-file')[0];
        if (!message && !fileInput.files.length) return;

        var fileErr = validateChatFileSize(fileInput.files[0]);
        if (fileErr) { alert(fileErr); return; }

        var formData = new FormData();
        formData.append('action', 'ybt_send_chat');
        formData.append('nonce', ybt_admin.user_nonce);
        formData.append('message', message);
        formData.append('target_user_id', selectedUserId);
        if (fileInput.files.length) {
            formData.append('chat_file', fileInput.files[0]);
        }

        sending = true;
        $('#send-chat').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                sending = false;
                $('#send-chat').prop('disabled', false).html('<span class="dashicons dashicons-arrow-right-alt2"></span>');
                if (response.success) {
                    $('#chat-input').val('').css('height', 'auto');
                    $('#chat-file').val('');
                    $('#admin-file-preview').hide();
                    loadUserChat(selectedUserId);
                } else {
                    alert('Error: ' + (response.data || 'Failed to send message.'));
                }
            },
            error: function () {
                sending = false;
                $('#send-chat').prop('disabled', false).html('<span class="dashicons dashicons-arrow-right-alt2"></span>');
                alert('A server error occurred. The file may be too large for the server.');
            }
        });
    }

    // --- Load chat ---
    function loadUserChat(userId) {
        if (!userId) return;
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_get_user_chat',
                nonce: ybt_admin.user_nonce,
                user_id: userId
            },
            success: function (response) {
                if (response.success && response.data) {
                    if (lastChatMessageCount > 0 && response.data.length > lastChatMessageCount) {
                        var latestMsg = response.data[response.data.length - 1];
                        if (latestMsg.is_admin == 0 && typeof Notification !== 'undefined' && Notification.permission === 'granted') {
                            new Notification('New Message', {
                                body: 'From ' + latestMsg.username + ': ' + (latestMsg.message || 'Sent an attachment')
                            });
                        }
                    }
                    lastChatMessageCount = response.data.length;

                    var html = '';
                    response.data.forEach(function (msg) {
                        var isAdmin = msg.is_admin == 1;
                        var time = new Date(msg.date_created).toLocaleString();
                        var safeMessage = escapeHtml(msg.message);
                        var senderName = isAdmin ? 'Admin' : (msg.username || 'User');
                        var bubbleStyle = isAdmin
                            ? 'background: var(--ybt-admin-msg); color:#fff; border-bottom-right-radius:4px;'
                            : 'background: var(--ybt-user-msg); color: var(--ybt-text); border-bottom-left-radius:4px;';
                        var align = isAdmin ? 'text-align: right;' : '';

                        html += '<div style="margin-bottom: 12px; ' + align + '">' +
                            '<div style="display: inline-block; max-width: 80%; padding: 10px 15px; border-radius: 18px; font-size: 14px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); ' + bubbleStyle + '">' +
                            '<div style="font-size: 11px; opacity: 0.8; margin-bottom: 4px;">' + escapeHtml(senderName) + '</div>' +
                            '<div style="word-break: break-word;">' + safeMessage + '</div>' +
                            (msg.attachment ? renderAttachment(msg.attachment) : '') +
                            '<div style="font-size: 10px; opacity: 0.7; margin-top: 4px; text-align: right;">' + time + '</div>' +
                            '</div></div>';
                    });
                    $('#chat-messages').html(html).scrollTop($('#chat-messages')[0].scrollHeight);
                }
            }
        });
    }

    function renderAttachment(url) {
        if (!url) return '';
        var isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(url);
        var div = document.createElement('div');
        div.style.marginTop = '8px';
        if (isImage) {
            var img = document.createElement('img');
            img.src = url;
            img.style.cssText = 'max-width: 100%; border-radius: 8px; cursor: pointer;';
            img.addEventListener('click', function () { window.open(url, '_blank'); });
            div.appendChild(img);
        } else {
            var a = document.createElement('a');
            a.href = url;
            a.target = '_blank';
            a.style.cssText = 'color: inherit; text-decoration: underline; font-size: 12px;';
            a.textContent = '\uD83D\uDCCE ' + (url.split('/').pop() || 'File');
            div.appendChild(a);
        }
        return div.outerHTML;
    }
})(jQuery);

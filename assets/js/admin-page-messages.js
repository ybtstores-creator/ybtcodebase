/**
 * YBT Packer — Messages page logic
 * Extracted from admin-messages.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
    var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

    var escapeHtml = function (u) {
        return u ? String(u).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    var MAX_FILE_SIZE = 5 * 1024 * 1024;

    function validateFileSize(file, fieldName) {
        if (!file) return null;
        if (file.size > MAX_FILE_SIZE) {
            var mb = (file.size / (1024 * 1024)).toFixed(1);
            return fieldName + ' is ' + mb + 'MB, but the maximum allowed is 5MB. Please compress the image or use a URL instead.';
        }
        return null;
    }

    // Popup Settings
    $(document).on('submit', '#popup-settings-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var imageFile = $('#popup-image')[0].files[0];
        var error = validateFileSize(imageFile, 'Popup image');
        if (error) { alert(error); return; }

        var formData = new FormData();
        formData.append('action', 'ybt_save_alert_settings');
        formData.append('nonce', nonce);
        formData.append('popup_enabled', $('#popup-enabled').is(':checked') ? '1' : '0');
        formData.append('popup_message', $('#popup-message').val());
        formData.append('popup_url', $('#popup-url').val());
        if (imageFile) formData.append('popup_image', imageFile);

        var $btn = $form.find('button[type="submit"]');
        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: ajaxUrl, type: 'POST', data: formData, processData: false, contentType: false,
            success: function (r) {
                if (r.success) { alert('Popup settings saved!'); location.reload(); }
                else { alert('Error: ' + escapeHtml(r.data || 'Unknown error')); $btn.prop('disabled', false).text('Save Popup Settings'); }
            },
            error: function () { alert('A server error occurred. The file may be too large for the server.'); $btn.prop('disabled', false).text('Save Popup Settings'); }
        });
    });

    $(document).on('click', '#remove-popup-image', function () {
        if (confirm('Remove popup image?')) {
            $.post(ajaxUrl, { action: 'ybt_save_alert_settings', nonce: nonce, remove_popup_image: '1' }, function (r) {
                if (r.success) location.reload(); else alert('Error: ' + escapeHtml(r.data));
            }).fail(function () { alert('Server error.'); });
        }
    });

    // Dashboard Messages
    $(document).on('submit', '#add-message-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var message = $('#message-text').val().trim();
        var videoUrl = $('#video-url').val().trim();
        var imageFile = $('#message-image')[0].files[0];

        if (!message) { alert('Please enter a message'); return; }
        var error = validateFileSize(imageFile, 'Message image');
        if (error) { alert(error); return; }

        var formData = new FormData();
        formData.append('action', 'ybt_add_message');
        formData.append('nonce', nonce);
        formData.append('message', message);
        formData.append('video_url', videoUrl);
        if (imageFile) formData.append('message_image', imageFile);

        var $btn = $form.find('button[type="submit"]');
        $btn.prop('disabled', true).text('Sending...');

        $.ajax({
            url: ajaxUrl, type: 'POST', data: formData, processData: false, contentType: false,
            success: function (response) {
                $btn.prop('disabled', false).text('Send Message');
                if (response.success) { alert('Message sent successfully!'); location.reload(); }
                else { alert('Error: ' + escapeHtml(response.data)); }
            },
            error: function () { $btn.prop('disabled', false).text('Send Message'); alert('A server error occurred. The file may be too large for the server.'); }
        });
    });

    $(document).on('click', '.delete-message', function () {
        var id = $(this).data('id');
        if (!confirm('Delete this message?')) return;
        $.ajax({
            url: ajaxUrl, type: 'POST',
            data: { action: 'ybt_delete_message', nonce: nonce, message_id: id },
            success: function (response) {
                if (response.success) { $('tr[data-id="' + id + '"]').fadeOut(); alert('Message deleted successfully!'); }
                else { alert('Error: ' + escapeHtml(response.data)); }
            },
            error: function () { alert('Server error.'); }
        });
    });

})(jQuery);

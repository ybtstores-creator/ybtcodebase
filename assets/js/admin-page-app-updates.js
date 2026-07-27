/**
 * YBT Packer — App Updates page logic
 * Extracted from admin-app-updates.php inline <script> block.
 *
 * Handles: "Use this" APK URL shortcut, hide update banner, save & push update form.
 */
/* global jQuery, ybt_admin, ajaxurl */

(function ($) {
    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            ajax_url: typeof ajaxurl !== 'undefined' ? ajaxurl : ''
        };
    }

    var ajaxUrl = ybt_admin.ajax_url || ajaxurl;

    // --- "Use this" shortcut to fill URL field from existing APK ---
    $(document).on('click', '.ybt-use-apk-url', function () {
        $('#ybt-download-url').val($(this).data('url'));
    });

    // --- Hide Update Banner shortcut button ---
    $(document).on('click', '#ybt-hide-update-btn', function () {
        var $btn = $(this);
        // Read current values from the page to preserve them when toggling visibility
        var currentVersion = $('input[name="app_version"]').val() || '';
        var currentUrl = $('#ybt-download-url').val() || '';
        var currentMsg = $('textarea[name="update_message"]').val() || '';
        $btn.prop('disabled', true).text('Hiding...');
        $.post(ajaxUrl, {
            action: 'ybt_save_app_update',
            nonce: ybt_admin.nonce,
            update_enabled: 0,
            app_version: currentVersion,
            download_url: currentUrl,
            update_message: currentMsg
        }, function (r) {
            $btn.prop('disabled', false).text('Hide Update Banner');
            showNotice(r.success, r.success ? '✅ Update banner hidden from users.' : '❌ ' + (r.data || 'Unknown error'));
        }).fail(function () {
            $btn.prop('disabled', false).text('Hide Update Banner');
            showNotice(false, '❌ Server error. Please try again.');
        });
    });

    // --- Main form submit ---
    $(document).on('submit', '#ybt-app-update-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        $btn.prop('disabled', true).text('Saving...');

        var fd = new FormData(this);
        fd.append('action', 'ybt_save_app_update');
        fd.append('nonce', ybt_admin.nonce);

        // Handle toggle (FormData skips unchecked boxes)
        if (!$form.find('input[name="update_enabled"]').is(':checked')) {
            fd.set('update_enabled', '0');
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (r) {
                $btn.prop('disabled', false).text('Save & Push Update');
                if (r.success) {
                    showNotice(true, '✅ ' + (r.data.message || 'Update saved.'));
                    if (r.data.download_url) {
                        $('#ybt-download-url').val(r.data.download_url);
                    }
                    setTimeout(function () { location.reload(); }, 1500);
                } else {
                    showNotice(false, '❌ ' + (r.data || 'Unknown error'));
                }
            },
            error: function () {
                $btn.prop('disabled', false).text('Save & Push Update');
                showNotice(false, '❌ Server error. Please try again.');
            }
        });
    });

    function showNotice(success, msg) {
        var cls = success ? 'notice-success' : 'notice-error';
        $('#ybt-app-update-notice').html('<div class="notice ' + cls + ' is-dismissible"><p>' + msg + '</p></div>');
        $('html, body').animate({ scrollTop: 0 }, 400);
    }
})(jQuery);

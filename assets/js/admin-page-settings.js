/**
 * YBT Packer — General Settings page logic
 * Extracted from admin-settings.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    if (typeof ybt_admin === 'undefined') return;

    var escapeHtml = function (u) {
        return u ? String(u).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    // Tab switching
    $(document).on('click', '.ybt-tab', function (e) {
        e.preventDefault();
        $('.ybt-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.ybt-tab-content').hide();
        $($(this).attr('href')).show();
    });

    // Generic form save handler
    function saveForm($form, ajaxAction, btnText, onSuccess) {
        $form.on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('button[type="submit"]');
            var orig = $btn.text();
            $btn.prop('disabled', true).text('Saving...');

            var fd = new FormData(this);
            fd.append('action', ajaxAction);
            fd.append('nonce', ybt_admin.nonce);

            // Handle checkbox state for FormData
            $(this).find('input[type="checkbox"]').each(function () {
                var name = $(this).attr('name');
                if (name && !fd.has(name)) {
                    fd.set(name, $(this).is(':checked') ? '1' : '0');
                }
            });

            $.ajax({
                url: ybt_admin.ajax_url,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function (res) {
                    $btn.prop('disabled', false).text(orig);
                    if (res.success) {
                        alert(btnText + ' saved successfully!');
                        if (onSuccess) onSuccess(res);
                        else location.reload();
                    } else {
                        alert('Error: ' + escapeHtml(res.data));
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).text(orig);
                    alert('A server error occurred. Please try again.');
                }
            });
        });
    }

    // Attach form handlers
    saveForm($('#ybt-alert-settings-form'), 'ybt_save_alert_settings', 'Popup');
    saveForm($('#ybt-pricing-settings-form'), 'ybt_save_pricing_settings', 'Pricing');
    saveForm($('#ybt-email-settings-form'), 'ybt_save_email_settings', 'Email');
    saveForm($('#ybt-sms-settings-form'), 'ybt_save_sms_settings', 'SMS');

    // FCM form (special: validates JSON first)
    $('#ybt-fcm-settings-form').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]');
        var orig = $btn.text();
        var json = $(this).find('textarea').val().trim();

        if (!json) { alert('Please paste the Service Account JSON first.'); return; }
        try { JSON.parse(json); } catch (err) { alert('Invalid JSON format. Please check your input.'); return; }

        $btn.prop('disabled', true).text('Encrypting & Saving...');
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: { action: 'ybt_save_fcm_settings', nonce: ybt_admin.nonce, fcm_json: json },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                if (res.success) { alert('Firebase credentials encrypted and saved securely!'); location.reload(); }
                else { alert('Error: ' + escapeHtml(res.data)); }
            },
            error: function () {
                $btn.prop('disabled', false).text(orig);
                alert('A server error occurred.');
            }
        });
    });

    // Test FCM
    $(document).on('click', '#ybt-test-fcm', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Testing...');
        $.post(ybt_admin.ajax_url, { action: 'ybt_test_fcm_connection', nonce: ybt_admin.nonce }, function (r) {
            $btn.prop('disabled', false).text('Test Connection');
            alert(r.success ? 'Success! ' + r.data : 'Failed: ' + escapeHtml(r.data));
        });
    });

})(jQuery);

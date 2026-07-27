/**
 * YBT Packer — Email Settings page logic
 * Extracted from admin-email-settings.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');

    $(document).on('submit', '#email-settings-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var orig = $btn.text();
        $btn.prop('disabled', true).text('Saving...');

        var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'ybt_save_email_settings',
                nonce: nonce,
                from_email: $('#from_email').val(),
                from_name: $('#from_name').val(),
                enable_notifications: $('#enable_notifications').is(':checked') ? 1 : 0
            },
            success: function (response) {
                $btn.prop('disabled', false).text(orig);
                if (response.success) {
                    alert('Email settings saved successfully!');
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function () {
                $btn.prop('disabled', false).text(orig);
                alert('Error saving email settings');
            }
        });
    });

})(jQuery);

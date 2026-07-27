/**
 * YBT Packer — Payment Settings page logic
 * Extracted from admin-payment-settings.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
    var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

    $(document).on('submit', '#ybt-payment-form', function (e) {
        e.preventDefault();

        var $btn = $('#save-payment-btn');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');

        var fd = new FormData(this);
        fd.append('action', 'ybt_save_payment_settings');
        fd.append('nonce', nonce);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (r) {
                if (r.success) {
                    alert('Success: Payment details have been updated.');
                    location.reload();
                } else {
                    alert('Error: ' + (r.data || 'Unknown error occurred.'));
                    $btn.prop('disabled', false).html(origHtml);
                }
            },
            error: function () {
                alert('Server Error: Connection failed. Please check your internet or server logs.');
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

})(jQuery);

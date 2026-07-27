/**
 * YBT Packer — Site Export page logic
 * Extracted from admin-site-export.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    $(document).on('click', '#export-site-data', function () {
        var $btn = $(this);
        var $status = $('#export-status');

        $btn.prop('disabled', true).text('Exporting...');
        $status.html('<div class="notice notice-info"><p>Preparing export...</p></div>');

        var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';
        var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');

        var form = $('<form>', { method: 'POST', action: ajaxUrl });
        form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_site_export' }));
        form.append($('<input>', { type: 'hidden', name: 'nonce', value: nonce }));
        $('body').append(form);
        form.submit();
        form.remove();

        setTimeout(function () {
            $btn.prop('disabled', false).text('Export Site Data');
            $status.html('<div class="notice notice-success"><p>Export file should have downloaded. Check your downloads folder.</p></div>');
        }, 2000);
    });

})(jQuery);

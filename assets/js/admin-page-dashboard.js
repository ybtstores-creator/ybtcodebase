/**
 * YBT Packer — Dashboard page logic
 * Extracted from admin-dashboard.php inline <script> block.
 *
 * Handles: DB repair button, data export.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') return;

    // Fix DB tables
    $(document).on('click', '#ybt-fix-db', function () {
        var $btn = $(this);
        var $status = $('#ybt-fix-status');
        if (!confirm('This will create missing database tables. Proceed?')) return;
        $btn.prop('disabled', true);
        $status.text('Running...').css('color', '#0B7A70');
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: { action: 'ybt_recreate_tables', nonce: ybt_admin.nonce },
            success: function (response) {
                if (response.success) {
                    $status.text('Done! Reloading...').css('color', '#22C55E');
                    setTimeout(function () { location.reload(); }, 1500);
                } else {
                    $status.text('Error: ' + (response.data || 'Failed')).css('color', '#EF4444');
                    $btn.prop('disabled', false);
                }
            },
            error: function () {
                $status.text('Network error.').css('color', '#EF4444');
                $btn.prop('disabled', false);
            }
        });
    });

    // Export data via form POST (avoids nonce leakage in URL)
    window.ybtExportData = function () {
        var $form = $('<form>', { method: 'POST', action: ybt_admin.ajax_url });
        $form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_export_data' }));
        $form.append($('<input>', { type: 'hidden', name: 'nonce', value: ybt_admin.nonce }));
        $('body').append($form);
        $form.submit();
        $form.remove();
    };
})(jQuery);

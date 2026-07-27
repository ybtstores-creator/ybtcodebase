/**
 * YBT Packer — Tools & Data Management page logic
 * Extracted from admin-tools.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
    var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

    // Helper: run a maintenance action with confirmation
    function runTool(btnSelector, confirmMsg, ajaxAction, extraData) {
        $(document).on('click', btnSelector, function () {
            if (!confirm(confirmMsg)) return;
            var $btn = $(this);
            var orig = $btn.text();
            $btn.prop('disabled', true).text('Running...');
            var data = $.extend({ action: ajaxAction, nonce: nonce }, extraData || {});
            $.post(ajaxUrl, data, function (r) {
                alert(typeof r.data === 'string' ? r.data : (r.data && r.data.message ? r.data.message : 'Done'));
                $btn.prop('disabled', false).text(orig);
            }).fail(function () {
                alert('Server error. Please try again.');
                $btn.prop('disabled', false).text(orig);
            });
        });
    }

    // Export
    $(document).on('click', '#btn-export-site', function () {
        window.location.href = ajaxUrl + '?action=ybt_site_export&nonce=' + nonce;
    });

    // Import
    $(document).on('submit', '#form-import-site', function (e) {
        e.preventDefault();
        if (!confirm('Are you sure? This will import data into the database.')) return;
        var $btn = $(this).find('button');
        var orig = $btn.text();
        $btn.prop('disabled', true).text('Importing...');
        var fd = new FormData(this);
        fd.append('action', 'ybt_site_import');
        fd.append('nonce', nonce);
        $.ajax({ url: ajaxUrl, type: 'POST', data: fd, processData: false, contentType: false,
            success: function (r) { alert(r.data); $btn.prop('disabled', false).text(orig); if (r.success) location.reload(); },
            error: function () { alert('Import failed due to server error.'); $btn.prop('disabled', false).text(orig); }
        });
    });

    // Reset All
    $(document).on('click', '#btn-reset-all', function () {
        if (confirm('DANGER: Are you sure you want to delete ALL tracking data, chats, and logs? This cannot be undone.')) {
            $.post(ajaxUrl, { action: 'ybt_reset_data', nonce: nonce }, function (r) { alert(r.data); location.reload(); });
        }
    });

    // Reset User
    $(document).on('click', '#btn-reset-user', function () {
        var u = $('#reset-user-input').val();
        if (!u) { alert('Please enter a username.'); return; }
        if (confirm('Delete all tracking and chat data for user: ' + u + '?')) {
            $.post(ajaxUrl, { action: 'ybt_reset_user_data', nonce: nonce, username: u }, function (r) { alert(r.data); $('#reset-user-input').val(''); });
        }
    });

    // Maintenance tools
    runTool('#btn-assign-ids', 'Assign unique IDs to all users without IDs?', 'ybt_assign_missing_user_ids');
    runTool('#btn-fix-db', 'Re-run the table creation script? This is non-destructive.', 'ybt_recreate_tables');
    runTool('#btn-fix-nulls', 'Set all blank shipping methods to Sea?', 'ybt_fix_null_shipping');
    runTool('#btn-fix-packed-date', 'This will update date_packed for all packed items that are missing the timestamp. Continue?', 'ybt_fix_packed_items_date');
    runTool('#btn-opt-img', 'Clean up unused image references in the database? This is non-destructive.', 'ybt_optimize_existing_images');

})(jQuery);

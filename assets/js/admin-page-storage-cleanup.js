/**
 * YBT Packer — Storage Cleanup page logic.
 * Calls POST /wp-json/ybt-admin/v1/tracking/cleanup-images
 * (admin REST endpoint, auth via WP REST nonce).
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var restUrl = (typeof ybt_admin !== 'undefined' && ybt_admin.rest_url) ? ybt_admin.rest_url : '';
    var restNonce = (typeof ybt_admin !== 'undefined' && ybt_admin.rest_nonce) ? ybt_admin.rest_nonce : '';

    function callCleanup(execute, done) {
        var payload = {
            user_id: parseInt($('#cleanup-user').val(), 10) || 0,
            older_than_days: parseInt($('#cleanup-days').val(), 10) || 90,
            execute: !!execute
        };

        fetch(restUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': restNonce
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (json && json.success && json.data) {
                done(null, json.data);
            } else {
                var msg = (json && json.message) ? json.message : 'Unknown error';
                done(msg, null);
            }
        })
        .catch(function (err) { done(err.message || 'Request failed', null); });
    }

    function renderResult(data, isPreview) {
        var $box = $('#cleanup-result');
        $box.show();
        $box.html(
            '<div class="stat-grid">' +
                '<div class="stat"><div class="num">' + (data.items_scanned || 0) + '</div><div class="lbl">Items Scanned</div></div>' +
                '<div class="stat"><div class="num">' + (data.images_removed || 0) + '</div><div class="lbl">Images ' + (isPreview ? 'To Remove' : 'Removed') + '</div></div>' +
                '<div class="stat"><div class="num">' + (data.bytes_freed_human || '0 B') + '</div><div class="lbl">' + (isPreview ? 'Space To Free' : 'Space Freed') + '</div></div>' +
            '</div>' +
            '<div class="msg">' + (data.message || '') + '</div>'
        );
    }

    // Preview (dry run)
    $(document).on('click', '#cleanup-preview-btn', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Scanning...');
        $('#cleanup-confirm').hide();
        $('#cleanup-confirm-check').prop('checked', false);
        $('#cleanup-execute-btn').prop('disabled', true);

        callCleanup(false, function (err, data) {
            $btn.prop('disabled', false).html('<i class="fas fa-eye"></i> Preview');
            if (err) {
                $('#cleanup-result').show().html('<div class="msg" style="color:#c82333;">Error: ' + err + '</div>');
                return;
            }
            renderResult(data, true);
            if ((data.images_removed || 0) > 0) {
                $('#cleanup-confirm').show();
            } else {
                $('#cleanup-confirm').hide();
            }
        });
    });

    // Gate execute button on confirmation checkbox
    $(document).on('change', '#cleanup-confirm-check', function () {
        $('#cleanup-execute-btn').prop('disabled', !$(this).is(':checked'));
    });

    // Execute (actual delete)
    $(document).on('click', '#cleanup-execute-btn', function () {
        if (!confirm('This will permanently delete the previewed images from disk. Continue?')) return;

        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Deleting...');

        callCleanup(true, function (err, data) {
            $btn.prop('disabled', false).html('<i class="fas fa-trash"></i> Delete Now');
            if (err) {
                $('#cleanup-result').show().html('<div class="msg" style="color:#c82333;">Error: ' + err + '</div>');
                return;
            }
            renderResult(data, false);
            $('#cleanup-confirm').hide();
            $('#cleanup-confirm-check').prop('checked', false);
            $('#cleanup-execute-btn').prop('disabled', true);
        });
    });

})(jQuery);

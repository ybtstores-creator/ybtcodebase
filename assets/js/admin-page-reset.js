/**
 * YBT Packer — Reset Data page logic
 * Extracted from admin-reset-data.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
    var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

    // Enable/disable reset button based on checkbox
    $(document).on('change', '#confirm-reset', function () {
        $('#reset-data-btn').prop('disabled', !$(this).is(':checked'));
    });

    // Enable/disable user reset button based on selection
    $(document).on('change', '#reset-user', function () {
        $('#reset-user-btn').prop('disabled', $(this).val() === '');
    });

    // Reset all data
    $(document).on('click', '#reset-data-btn', function () {
        if (!confirm('Are you absolutely sure you want to delete ALL data? This cannot be undone!')) return;
        if (!confirm('This is your final warning. All tracking numbers, messages, and settings will be permanently deleted. Continue?')) return;

        var $btn = $(this);
        $btn.prop('disabled', true).text('Resetting...');

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_reset_data', nonce: nonce },
            success: function (response) {
                if (response.success) {
                    alert('All data has been reset successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Reset All Data');
                }
            },
            error: function () {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Reset All Data');
            }
        });
    });

    // Reset specific user data
    $(document).on('click', '#reset-user-btn', function () {
        var username = $('#reset-user').val();
        if (!username) return;
        if (!confirm('Are you sure you want to delete all data for user "' + username + '"? This cannot be undone!')) return;

        var $btn = $(this);
        $btn.prop('disabled', true).text('Resetting...');

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_reset_user_data', nonce: nonce, username: username },
            success: function (response) {
                if (response.success) {
                    alert('User data has been reset successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Reset User Data');
                }
            },
            error: function () {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Reset User Data');
            }
        });
    });

})(jQuery);

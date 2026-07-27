/**
 * YBT Packer — User Summary page logic
 * Extracted from admin-user-summary.php inline <script> for M26/M27 audit fix.
 * Handles user details toggle and auto-expand for filtered users.
 */
/* global jQuery */
(function ($) {
    'use strict';

    // Toggle user details via data-action delegation
    $(document).on('click', '[data-action="toggle-user-details"]', function () {
        var md5 = $(this).data('user');
        var $details = $('#user-details-' + md5);
        var $icon = $(this).find('.toggle-icon');

        if ($details.is(':visible')) {
            $details.slideUp(200);
            $icon.css('transform', 'rotate(0deg)');
        } else {
            $details.slideDown(200);
            $icon.css('transform', 'rotate(180deg)');
        }
    });

})(jQuery);

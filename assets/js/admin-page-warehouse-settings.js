/**
 * YBT Packer — Warehouse Settings page logic
 * Extracted from admin-warehouse-settings.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
    var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';

    $(document).on('submit', '.warehouse-settings-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var orig = $btn.text();
        var shippingType = $form.data('type');

        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: ajaxUrl, type: 'POST',
            data: {
                action: 'ybt_save_warehouse_settings',
                nonce: nonce,
                shipping_type: shippingType,
                address: $form.find('.address').val(),
                phone: $form.find('.phone').val(),
                email: $form.find('.email').val(),
                hours: $form.find('.hours').val(),
                is_active: $form.find('.is_active').is(':checked') ? 1 : 0
            },
            success: function (response) {
                $btn.prop('disabled', false).text(orig);
                if (response.success) { alert(response.data); }
                else { alert('Error: ' + response.data); }
            },
            error: function () {
                $btn.prop('disabled', false).text(orig);
                alert('System Error. Check console.');
            }
        });
    });

})(jQuery);

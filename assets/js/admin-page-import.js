/**
 * YBT Packer — Site Import page logic
 * Extracted from admin-site-import.php inline <script> for M26/M27 audit fix.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    $(document).on('submit', '#import-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var $status = $('#import-status');
        var fileInput = $('#import_file')[0];

        if (!fileInput.files.length) {
            $status.html('<div class="notice notice-error"><p>Please select a file to import.</p></div>');
            return;
        }

        var file = fileInput.files[0];
        if (!file.name.toLowerCase().endsWith('.json')) {
            $status.html('<div class="notice notice-error"><p>Please select a valid JSON file.</p></div>');
            return;
        }

        $btn.prop('disabled', true).text('Importing...');
        $status.html('<div class="notice notice-info"><p>Importing data, please wait...</p></div>');

        var nonce = typeof ybt_admin !== 'undefined' ? ybt_admin.nonce : '';
        var ajaxUrl = typeof ybt_admin !== 'undefined' ? ybt_admin.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');

        var formData = new FormData();
        formData.append('action', 'ybt_site_import');
        formData.append('nonce', nonce);
        formData.append('import_file', file);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                $btn.prop('disabled', false).text('Import Data');
                if (response.success) {
                    $status.html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                    $form[0].reset();
                } else {
                    $status.html('<div class="notice notice-error"><p>Import failed: ' + response.data + '</p></div>');
                }
            },
            error: function () {
                $btn.prop('disabled', false).text('Import Data');
                $status.html('<div class="notice notice-error"><p>Import failed due to a server error.</p></div>');
            }
        });
    });

})(jQuery);

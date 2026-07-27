/**
 * YBT Packer — Bulk Import page logic
 * Extracted from admin-bulk-import.php inline <script> block.
 *
 * Handles: CSV template download, file upload with progress, import results, recent imports.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            ajax_url: typeof ajaxurl !== 'undefined' ? ajaxurl : ''
        };
    }

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (u) {
        return u ? String(u).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    // --- Download CSV Template ---
    $(document).on('click', '#download-template', function (e) {
        e.preventDefault();
        var csvContent = "tracking_number,username,status,description\nABC123456789,john_doe,received,iPhone case\nDEF987654321,jane_smith,not_received,Running shoes\nGHI456789123,,received,Anonymous parcel";
        var blob = new Blob([csvContent], { type: 'text/csv' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'ybt-tracking-template.csv';
        a.click();
        URL.revokeObjectURL(url);
    });

    // --- Bulk Import Form ---
    $(document).on('submit', '#bulk-import-form', function (e) {
        e.preventDefault();

        var fileInput = $('#csv-file')[0];
        if (!fileInput.files.length) {
            alert('Please select a CSV file');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'ybt_bulk_import');
        formData.append('nonce', ybt_admin.nonce);
        formData.append('csv_file', fileInput.files[0]);
        formData.append('import_status', $('#import-status').val());
        formData.append('skip_duplicates', $('#skip-duplicates').is(':checked') ? '1' : '0');
        formData.append('auto_assign_users', $('#auto-assign-users').is(':checked') ? '1' : '0');

        $('#import-progress').show();
        $('#import-results').hide();

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function (evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = evt.loaded / evt.total * 100;
                        $('.progress-fill').css('width', percentComplete + '%');
                        $('#progress-text').text('Uploading... ' + Math.round(percentComplete) + '%');
                    }
                }, false);
                return xhr;
            },
            success: function (response) {
                $('#import-progress').hide();
                $('#import-results').show();

                if (response.success) {
                    var importedCount = parseInt(response.data.imported || 0);
                    var duplicateCount = parseInt(response.data.duplicates || 0);
                    var errorCount = parseInt(response.data.errors || 0);

                    if (duplicateCount > 0 && importedCount === 0) {
                        alert('DUPLICATES FOUND: ' + duplicateCount + ' tracking numbers already exist and were skipped.');
                    }

                    var resultsHtml = '<div class="notice notice-success"><p>' + escapeHtml(response.data.message) + '</p></div>' +
                        '<ul>' +
                        '<li>Successfully imported: ' + importedCount + '</li>' +
                        '<li>Skipped duplicates: ' + duplicateCount + '</li>' +
                        '<li>Errors: ' + errorCount + '</li>' +
                        '</ul>';

                    if (response.data.error_details && response.data.error_details.length > 0) {
                        resultsHtml += '<h4>Error Details:</h4><ul class="text-danger">';
                        response.data.error_details.forEach(function (err) {
                            resultsHtml += '<li>' + escapeHtml(err) + '</li>';
                        });
                        resultsHtml += '</ul>';
                    }

                    $('#results-content').html(resultsHtml);
                    $('#bulk-import-form')[0].reset();
                    loadRecentImports();
                } else {
                    $('#results-content').html('<div class="notice notice-error"><p>Error: ' + escapeHtml(response.data) + '</p></div>');
                }
            },
            error: function () {
                $('#import-progress').hide();
                $('#import-results').show();
                $('#results-content').html('<div class="notice notice-error"><p>An error occurred during import.</p></div>');
            }
        });
    });

    // --- Recent Imports ---
    function loadRecentImports() {
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_get_recent_imports',
                nonce: ybt_admin.nonce
            },
            success: function (response) {
                if (response.success) {
                    $('#recent-imports').html(response.data);
                } else {
                    $('#recent-imports').html('<p>' + escapeHtml(response.data || 'No recent imports found.') + '</p>');
                }
            },
            error: function () {
                $('#recent-imports').html('<p class="text-danger">Failed to load recent imports.</p>');
            }
        });
    }

    loadRecentImports();
})(jQuery);

/**
 * YBT Packer — Advanced Search page logic
 * Extracted from admin-advanced-search.php inline <script> block.
 *
 * Handles: search form submission, results display with XSS protection.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') return;

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (unsafe) {
        if (!unsafe) return '';
        return String(unsafe)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    };

    // Clear form
    $(document).on('click', '#advanced-search-clear', function () {
        $('#advanced-search-form')[0].reset();
    });

    // Submit search
    $(document).on('submit', '#advanced-search-form', function (e) {
        e.preventDefault();

        var $resultsDiv = $('#search-results');
        $resultsDiv.html('<div class="ybt-search-loading"><i class="fas fa-spinner fa-spin"></i> ' + escapeHtml(ybt_admin.loading_text || 'Searching...') + '</div>');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_advanced_search',
                nonce: ybt_admin.nonce,
                date_from: $('#date_from').val(),
                date_to: $('#date_to').val(),
                status: $('#status').val(),
                username: $('#username').val(),
                tracking: $('#tracking').val()
            },
            success: function (response) {
                if (response.success && response.data) {
                    displayResults(response.data);
                } else {
                    var errorMsg = response.data || (ybt_admin.error_text || 'An error occurred.');
                    $resultsDiv.html('<div class="ybt-search-error"><p>' + escapeHtml(errorMsg) + '</p></div>');
                }
            },
            error: function () {
                $resultsDiv.html('<div class="ybt-search-error"><p>' + escapeHtml(ybt_admin.error_text || 'An error occurred.') + '</p></div>');
            }
        });
    });

    function displayResults(data) {
        if (!data || data.length === 0) {
            $('#search-results').html('<div class="ybt-search-empty"><p>' + escapeHtml(ybt_admin.no_results_text || 'No results found.') + '</p></div>');
            return;
        }

        var html = '<div class="ybt-search-results-card"><table class="wp-list-table widefat striped">';
        html += '<thead><tr>';
        html += '<th>Tracking #</th>';
        html += '<th>Username</th>';
        html += '<th>Status</th>';
        html += '<th>Date Added</th>';
        html += '<th>Date Received</th>';
        html += '<th>Description</th>';
        html += '</tr></thead><tbody>';

        $.each(data, function (index, item) {
            html += '<tr>';
            html += '<td><strong>' + escapeHtml(item.tracking_number) + '</strong></td>';
            html += '<td>' + escapeHtml(item.username || 'Anonymous') + '</td>';
            html += '<td><span class="badge-glass">' + escapeHtml(String(item.status || '').replace(/_/g, ' ')) + '</span></td>';
            html += '<td>' + escapeHtml(item.date_added || '-') + '</td>';
            html += '<td>' + escapeHtml(item.date_received || '-') + '</td>';
            html += '<td>' + escapeHtml(item.description || '-') + '</td>';
            html += '</tr>';
        });

        html += '</tbody></table></div>';
        $('#search-results').html(html);
    }
})(jQuery);

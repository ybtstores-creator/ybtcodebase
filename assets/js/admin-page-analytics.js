/**
 * YBT Packer — Analytics page logic
 * Extracted from admin-analytics.php inline <script> block.
 *
 * Handles: analytics data loading, Chart.js performance chart, quick actions.
 */
/* global jQuery, ybt_admin, Chart */

(function ($) {
    'use strict';

    var config = window.ybt_admin || {};

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (u) {
        return u ? String(u).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    // Load analytics data
    $.ajax({
        url: config.ajax_url,
        type: 'POST',
        data: {
            action: 'ybt_get_analytics',
            nonce: config.nonce
        },
        success: function (response) {
            if (response.success && response.data) {
                var data = response.data;
                $('#stat-users').text(data.total_users || 0);
                $('#stat-parcels').text(data.total_parcels || 0);
                $('#stat-not-received').text(data.not_received || 0);
                $('#stat-received').text(data.received || 0);
                $('#stat-packed').text(data.packed || 0);
                $('#stat-completed').text(data.completed || 0);
                $('#stat-today').text(data.today_parcels || 0);
                $('#stat-week').text(data.week_parcels || 0);
                $('#stat-month').text(data.month_parcels || 0);

                var topUsersHtml = '<ul class="ybt-list">';
                if (data.top_users && data.top_users.length > 0) {
                    data.top_users.forEach(function (user) {
                        topUsersHtml += '<li class="ybt-list-item"><strong>' + escapeHtml(user.username) + '</strong>: ' + (parseInt(user.count) || 0) + ' parcels</li>';
                    });
                } else {
                    topUsersHtml += '<li class="ybt-list-item" style="border-bottom: none;">No data available</li>';
                }
                topUsersHtml += '</ul>';
                $('#top-users-list').html(topUsersHtml);

                $('#analytics-loading').hide();
                $('#analytics-content').show();

                if (typeof Chart !== 'undefined') {
                    createPerformanceChart(data);
                }
            } else {
                $('#analytics-loading').html('<div class="ybt-alert ybt-alert-danger"><span class="ybt-alert-icon"><i class="fas fa-exclamation-triangle"></i></span><div class="ybt-alert-content"><p class="ybt-alert-message">Error loading analytics: ' + escapeHtml(response.data || 'Unknown error') + '</p></div></div>');
            }
        },
        error: function () {
            $('#analytics-loading').html('<div class="ybt-alert ybt-alert-danger"><span class="ybt-alert-icon"><i class="fas fa-exclamation-triangle"></i></span><div class="ybt-alert-content"><p class="ybt-alert-message">Failed to connect to the server.</p></div></div>');
        }
    });

    function createPerformanceChart(data) {
        var canvas = document.getElementById('performance-chart');
        if (!canvas) return;
        var ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Not Received', 'Received', 'Packed', 'Completed'],
                datasets: [{
                    label: 'Parcels by Status',
                    data: [data.not_received || 0, data.received || 0, data.packed || 0, data.completed || 0],
                    backgroundColor: ['var(--ybt-danger)', 'var(--ybt-warning)', '#8B5CF6', 'var(--ybt-success)']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true
            }
        });
    }

    // Quick actions
    $(document).on('click', '#auto-update-old', function () {
        if (!confirm('Auto-update parcels older than 30 days?')) return;
        $.post(config.ajax_url, {
            action: 'ybt_auto_update_old',
            nonce: config.nonce
        }, function (r) {
            alert(r.success ? escapeHtml(r.data) : 'Error: ' + escapeHtml(r.data));
        }).fail(function () { alert('Server error.'); });
    });

    $(document).on('click', '#send-reminders', function () {
        $.post(config.ajax_url, {
            action: 'ybt_send_reminders',
            nonce: config.nonce
        }, function (r) {
            alert(r.success ? escapeHtml(r.data) : 'Error: ' + escapeHtml(r.data));
        }).fail(function () { alert('Server error.'); });
    });

    $(document).on('click', '#generate-report', function () {
        var $form = $('<form>', { method: 'POST', action: config.ajax_url });
        $form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_generate_report' }));
        $form.append($('<input>', { type: 'hidden', name: 'nonce', value: config.nonce }));
        $('body').append($form);
        $form.submit();
        $form.remove();
    });
})(jQuery);

/**
 * YBT Packer — Smart Dashboard page logic
 * Extracted from admin-smart-dashboard.php inline <script> block.
 *
 * Handles: smart notifications, predictive insights, performance metrics, recommendations, smart search, auto-optimization.
 */
/* global jQuery, ybt_admin, ajaxurl */

(function ($) {
    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            ajax_url: typeof ajaxurl !== 'undefined' ? ajaxurl : ''
        };
    }

    var ajaxUrl = ybt_admin.ajax_url || ajaxurl;
    var nonce = ybt_admin.nonce;

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (str) {
        if (!str) return '';
        return $('<div>').text(str).html();
    };

    // Load all data on ready
    loadSmartNotifications();
    loadPredictiveInsights();
    loadPerformanceMetrics();
    loadSmartRecommendations();
    setupSmartSearch();
    setupOptimization();

    // Refresh periodically
    setInterval(function () {
        loadSmartNotifications();
        loadPerformanceMetrics();
    }, 30000);

    function loadSmartNotifications() {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_smart_notifications', nonce: nonce },
            success: function (response) {
                if (response.success) displayNotifications(response.data);
            }
        });
    }

    function displayNotifications(notifications) {
        var html = '';
        if (notifications.length === 0) {
            html = '<div class="notification success">&#10003; All systems running smoothly!</div>';
        } else {
            notifications.forEach(function (notif) {
                var title = escapeHtml(notif.title);
                var message = escapeHtml(notif.message);
                var action = notif.action ? escapeHtml(notif.action) : '';
                html += '<div class="notification ' + escapeHtml(notif.type) + '">' +
                    '<strong>' + title + '</strong><br>' + message +
                    (action ? '<br><em>Action: ' + action + '</em>' : '') + '</div>';
            });
        }
        $('#notifications-container').html(html);
    }

    function loadPredictiveInsights() {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_smart_analytics', nonce: nonce },
            success: function (response) {
                if (response.success) {
                    var data = response.data;
                    $('#next-week-prediction').html(escapeHtml(data.predictions.next_week_volume + ' parcels'));
                    $('#growth-trend').html(escapeHtml(data.predictions.growth_rate + '%')).addClass(data.predictions.trend);

                    if (data.peak_hours && data.peak_hours.length > 0) {
                        var hours = data.peak_hours.map(function (h) { return escapeHtml(h.hour + ':00'); }).join(', ');
                        $('#peak-hours').html(hours);
                    }
                }
            }
        });
    }

    function loadPerformanceMetrics() {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_performance_monitor', nonce: nonce },
            success: function (response) {
                if (response.success) {
                    var metrics = response.data;
                    $('#db-status').html(escapeHtml(metrics.database.response_time + 'ms')).addClass(metrics.database.status);
                    $('#memory-status').html(escapeHtml(metrics.memory.percentage + '%')).addClass(
                        metrics.memory.percentage < 70 ? 'good' : (metrics.memory.percentage < 90 ? 'warning' : 'critical')
                    );
                    $('#efficiency-status').html(escapeHtml(metrics.efficiency.completion_rate + '%')).addClass(
                        metrics.efficiency.completion_rate > 80 ? 'good' : (metrics.efficiency.completion_rate > 60 ? 'warning' : 'critical')
                    );
                }
            }
        });
    }

    function loadSmartRecommendations() {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: { action: 'ybt_smart_recommendations', nonce: nonce },
            success: function (response) {
                if (response.success) displayRecommendations(response.data);
            }
        });
    }

    function displayRecommendations(recommendations) {
        var html = '';
        if (recommendations.length === 0) {
            html = '<div class="recommendation-item low">No immediate recommendations. System is optimized!</div>';
        } else {
            recommendations.forEach(function (rec) {
                html += '<div class="recommendation-item ' + escapeHtml(rec.impact) + '">' +
                    '<div class="recommendation-title">' + escapeHtml(rec.title) + '</div>' +
                    '<div>' + escapeHtml(rec.description) + '</div>' +
                    '<div class="recommendation-action">Action: ' + escapeHtml(rec.action) + '</div></div>';
            });
        }
        $('#recommendations-content').html(html);
    }

    function setupSmartSearch() {
        var searchTimeout;
        $(document).on('input', '#smart-search', function () {
            var query = $(this).val();
            clearTimeout(searchTimeout);

            if (query.length < 2) {
                $('#search-suggestions').hide();
                return;
            }

            searchTimeout = setTimeout(function () {
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: { action: 'ybt_smart_search', nonce: nonce, query: query },
                    success: function (response) {
                        if (response.success) displaySearchResults(response.data);
                    }
                });
            }, 300);
        });
    }

    function displaySearchResults(data) {
        var html = '';
        if (data.suggestions.length > 0) {
            data.suggestions.forEach(function (suggestion) {
                html += '<div class="suggestion-item">' + escapeHtml(suggestion) + '</div>';
            });
            $('#search-suggestions').html(html).show();
        }

        var resultsHtml = '';
        if (data.results.length > 0) {
            var total = parseInt(data.total) || 0;
            resultsHtml = '<h4>Found ' + total + ' results:</h4>';
            data.results.forEach(function (result) {
                resultsHtml += '<div class="search-result"><strong>' + escapeHtml(result.tracking_number) + '</strong> - ' +
                    escapeHtml(result.username) + ' <span class="match-type">(' + escapeHtml(result.match_type) + ' match)</span></div>';
            });
        }
        $('#search-results').html(resultsHtml);
    }

    function setupOptimization() {
        $(document).on('click', '#run-optimization', function () {
            var $btn = $(this);
            $btn.prop('disabled', true).text('Optimizing...');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'ybt_auto_optimize', nonce: nonce },
                success: function (response) {
                    if (response.success) {
                        var html = '<h4>Optimization Complete:</h4><ul>';
                        response.data.optimizations.forEach(function (opt) {
                            html += '<li>&#10003; ' + escapeHtml(opt) + '</li>';
                        });
                        html += '</ul>';
                        $('#optimization-results').html(html);
                    }
                    $btn.prop('disabled', false).text('Run Smart Optimization');
                }
            });
        });
    }
})(jQuery);

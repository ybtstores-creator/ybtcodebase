/**
 * YBT Packer — Security page logic
 * Extracted from admin-security.php inline <script> for M26/M27 audit fix.
 * Handles SSL settings, CORS settings, API connection tests, and security data loading.
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    if (typeof ybt_admin === 'undefined') return;

    // Escape HTML to prevent stored XSS from server data
    var escHtml = function (s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c];
        });
    };

    // Save SSL settings
    $(document).on('submit', '#ybt-ssl-settings-form', function (e) {
        e.preventDefault();
        var $btn = $('#ybt-save-ssl-settings');
        $btn.prop('disabled', true).text('Updating...');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_save_ssl_settings',
                nonce: $('#ybt_ssl_nonce').val(),
                enforce_https: $('#ybt_enforce_https').is(':checked') ? '1' : '0'
            },
            success: function (response) {
                var msg = response.success
                    ? '<span class="text-success"><i class="fas fa-check"></i> Security protocol updated!</span>'
                    : '<span class="text-danger"><i class="fas fa-times"></i> Error: ' + response.data + '</span>';
                $('#ybt-ssl-message').html(msg);
                setTimeout(function () { $('#ybt-ssl-message').html(''); $btn.prop('disabled', false).text('Update Security Protocol'); }, 3000);
            },
            error: function () {
                $('#ybt-ssl-message').html('<span class="text-danger"><i class="fas fa-times"></i> Connection error</span>');
                $btn.prop('disabled', false).text('Update Security Protocol');
            }
        });
    });

    // Save CORS settings
    $(document).on('submit', '#ybt-cors-settings-form', function (e) {
        e.preventDefault();
        var $btn = $('#ybt-save-cors-settings');
        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_save_cors_settings',
                nonce: $('#ybt_cors_nonce').val(),
                allowed_origins: $('#ybt_allowed_origins').val(),
                mobile_api_url: $('#ybt_mobile_api_url').val()
            },
            success: function (response) {
                var msg = response.success
                    ? '<span class="text-success"><i class="fas fa-check"></i> Settings saved successfully!</span>'
                    : '<span class="text-danger"><i class="fas fa-times"></i> Error: ' + response.data + '</span>';
                $('#ybt-cors-message').html(msg);
                setTimeout(function () { $('#ybt-cors-message').html(''); $btn.prop('disabled', false).text('Save CORS Settings'); }, 3000);
            },
            error: function () {
                $('#ybt-cors-message').html('<span class="text-danger"><i class="fas fa-times"></i> Connection error</span>');
                $btn.prop('disabled', false).text('Save CORS Settings');
            }
        });
    });

    // Test API Connection
    $(document).on('click', '#ybt-test-api-connection', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Testing...');
        $('#ybt-api-test-results').show();
        $('#ybt-api-test-notice').removeClass('ybt-alert--error ybt-alert--success ybt-alert--warning').addClass('ybt-alert--info');
        $('#ybt-api-test-message').html('Testing connection to server...');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: { action: 'ybt_test_api_connection', nonce: ybt_admin.nonce },
            success: function (response) {
                var cls = response.success ? 'ybt-alert--success' : 'ybt-alert--error';
                var icon = response.success ? 'fa-check-circle' : 'fa-times-circle';
                var msg = response.success ? response.data.message : 'Error: ' + response.data;
                $('#ybt-api-test-notice').removeClass('ybt-alert--info').addClass(cls);
                $('#ybt-api-test-message').html('<i class="fas ' + icon + '"></i> ' + msg);
                $btn.prop('disabled', false).text('Test API Connection');
            },
            error: function () {
                $('#ybt-api-test-notice').removeClass('ybt-alert--info').addClass('ybt-alert--error');
                $('#ybt-api-test-message').html('<i class="fas fa-times-circle"></i> Connection failed - check server');
                $btn.prop('disabled', false).text('Test API Connection');
            }
        });
    });

    // Test Login Endpoint
    $(document).on('click', '#ybt-test-login', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Testing...');
        $('#ybt-api-test-results').show();
        $('#ybt-api-test-notice').removeClass('ybt-alert--error ybt-alert--success ybt-alert--warning').addClass('ybt-alert--info');
        $('#ybt-api-test-message').html('Testing login endpoint...');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: { action: 'ybt_test_login_endpoint', nonce: ybt_admin.nonce },
            success: function (response) {
                var cls = response.success ? 'ybt-alert--success' : 'ybt-alert--warning';
                var icon = response.success ? 'fa-check-circle' : 'fa-exclamation-circle';
                var msg = response.success ? 'Login endpoint working! Response: ' + response.data.message : 'Login endpoint responded: ' + response.data;
                $('#ybt-api-test-notice').removeClass('ybt-alert--info').addClass(cls);
                $('#ybt-api-test-message').html('<i class="fas ' + icon + '"></i> ' + msg);
                $btn.prop('disabled', false).text('Test Login Endpoint');
            },
            error: function (xhr) {
                $('#ybt-api-test-notice').removeClass('ybt-alert--info').addClass('ybt-alert--error');
                $('#ybt-api-test-message').html('<i class="fas fa-times-circle"></i> Error: ' + xhr.status + ' - ' + xhr.statusText);
                $btn.prop('disabled', false).text('Test Login Endpoint');
            }
        });
    });

    // Load security monitoring data
    function loadSecurityData() {
        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: { action: 'ybt_check_security', nonce: ybt_admin.nonce },
            success: function (response) {
                if (!response.success) return;
                var data = response.data;

                $('#stat-failed-logins').text(data.failed_logins_24h);
                $('#stat-suspicious-ips').text(data.suspicious_ips.length);
                $('#stat-total-users').text(data.total_users);
                $('#stat-admin-users').text(data.admin_users);

                var statusText;
                if (data.failed_logins_24h > 50) {
                    statusText = '<span class="text-danger">High alert - Many failed logins detected</span>';
                } else if (data.suspicious_ips.length > 0) {
                    statusText = '<span style="color:var(--ybt-warning);">Warning - Suspicious activity detected</span>';
                } else {
                    statusText = '<span style="color:var(--ybt-success);">All systems secure</span>';
                }
                $('#security-status').html(statusText);

                var suspiciousHtml = '<ul class="ybt-list">';
                if (data.suspicious_ips.length > 0) {
                    data.suspicious_ips.forEach(function (ip) {
                        suspiciousHtml += '<li class="ybt-list-item"><strong>' + escHtml(ip.ip_address) + '</strong>: ' + parseInt(ip.attempts, 10) + ' failed attempts ';
                        suspiciousHtml += '<button class="button button-small ybt-block-ip-btn" data-ip="' + escHtml(ip.ip_address) + '">Block IP</button>';
                        suspiciousHtml += '</li>';
                    });
                } else {
                    suspiciousHtml += '<li class="text-muted">No suspicious activity detected</li>';
                }
                $('#suspicious-ips-list').html(suspiciousHtml + '</ul>');

                var eventsHtml = '<ul class="ybt-list">';
                if (data.recent_security_events.length > 0) {
                    data.recent_security_events.forEach(function (event) {
                        var severityClass = event.severity === 'critical' ? 'text-danger' : 'text-warning';
                        eventsHtml += '<li class="ybt-list-item">';
                        eventsHtml += '<span class="' + escHtml(severityClass) + '" style="font-weight:bold;">' + escHtml(event.event_type.toUpperCase()) + '</span><br>';
                        eventsHtml += '<small>' + escHtml(event.description) + '</small><br>';
                        eventsHtml += '<small class="text-muted">' + new Date(event.date_created).toLocaleString() + '</small>';
                        eventsHtml += '</li>';
                    });
                } else {
                    eventsHtml += '<li class="text-muted">No recent security events</li>';
                }
                $('#security-events-list').html(eventsHtml + '</ul>');

                $('#security-loading').hide();
                $('#security-content').show();
            },
            error: function (xhr, status, error) {
                $('#security-status').html('<span class="text-danger">Error loading security data: ' + error + '</span>');
                $('#security-loading').hide();
                $('#security-content').show();
            }
        });
    }

    // Block IP handler
    $(document).on('click', '.ybt-block-ip-btn', function () {
        var $btn = $(this);
        var ip = $btn.data('ip');
        if (!confirm('Block IP address ' + ip + '? This prevents all future access.')) return;

        $btn.prop('disabled', true).text('Blocking...');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_block_ip',
                nonce: ybt_admin.nonce,
                ip_address: ip
            },
            success: function (response) {
                if (response.success) {
                    $btn.text('Blocked').css('color', 'red');
                    $btn.closest('.ybt-list-item').css('opacity', '0.5');
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Block IP');
                }
            },
            error: function () {
                alert('Connection error.');
                $btn.prop('disabled', false).text('Block IP');
            }
        });
    });

    // Load on init
    loadSecurityData();

})(jQuery);

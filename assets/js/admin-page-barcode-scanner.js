/**
 * YBT Packer — Barcode Scanner page logic
 * Extracted from admin-barcode-scanner.php inline <script> block.
 *
 * Handles: ZXing barcode scanner, manual tracking search, scan results display.
 */
/* global jQuery, ybt_admin, ZXing */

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

    var codeReader = null;
    var lastScanned = null;
    var scanning = false;

    try {
        if (typeof ZXing !== 'undefined') {
            codeReader = new ZXing.BrowserMultiFormatReader();
        }
    } catch (e) {
        if (typeof console !== 'undefined') console.error('ZXing library not initialized:', e);
    }

    // --- Start Scanner ---
    $(document).on('click', '#start-scan', function () {
        if (!codeReader) {
            alert('Scanner library not loaded.');
            return;
        }
        if (scanning) return;
        scanning = true;
        var $btn = $(this);
        $btn.text('Scanning...').addClass('button-disabled');

        codeReader.decodeFromVideoDevice(null, 'scanner-video', function (result, err) {
            if (result && result.text !== lastScanned) {
                lastScanned = result.text;
                searchTracking(result.text);
                setTimeout(function () { lastScanned = null; }, 5000);
            }
            if (err && typeof ZXing !== 'undefined' && !(err instanceof ZXing.NotFoundException)) {
                if (typeof console !== 'undefined') console.warn('[YBT Scanner] Runtime error:', err);
            }
        }).catch(function (err) {
            if (typeof console !== 'undefined') console.error('[YBT Scanner] Permission/Device error:', err);
            alert('Could not access camera. Ensure you are on HTTPS and granted permissions.');
            scanning = false;
            $('#start-scan').text('Start Scanner').removeClass('button-disabled');
        });
    });

    // --- Stop Scanner ---
    $(document).on('click', '#stop-scan', function () {
        if (codeReader) codeReader.reset();
        scanning = false;
        $('#start-scan').text('Start Scanner').removeClass('button-disabled');
    });

    // --- Manual Search ---
    $(document).on('click', '#manual-search', function () {
        var tracking = $('#manual-tracking').val().trim();
        if (tracking) {
            searchTracking(tracking);
        } else {
            alert('Please enter a tracking number.');
        }
    });

    // --- Search Tracking ---
    function searchTracking(tracking) {
        $('#scan-results').prepend('<div class="notice notice-info notice-alt"><p>Searching: <strong>' + escapeHtml(tracking) + '</strong></p></div>');

        $.ajax({
            url: ybt_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'ybt_scan_barcode',
                nonce: ybt_admin.nonce,
                barcode: tracking
            },
            success: function (response) {
                $('.notice-alt').remove();
                if (response.success && response.data) {
                    displayResult(response.data);
                } else {
                    $('#scan-results').prepend('<div class="notice notice-error is-dismissible"><p><strong>' + escapeHtml(tracking) + ':</strong> ' + escapeHtml(response.data || 'Not found') + '</p></div>');
                }
            },
            error: function () {
                $('.notice-alt').remove();
                $('#scan-results').prepend('<div class="notice notice-error"><p>Network error connecting to scanner handler.</p></div>');
            }
        });
    }

    // --- Display Result ---
    function displayResult(item) {
        if (!item) return;
        var isNew = item.old_status === 'new';
        var status = item.new_status || item.status;

        var html = '<div class="card" style="padding: 15px; border-left: 4px solid ' + (isNew ? 'var(--ybt-primary)' : 'var(--ybt-success)') + '; margin-bottom: 10px;">';
        html += '<h3 style="margin-top:0;">' + (isNew ? '🆕 Added' : '✅ Updated') + ': ' + escapeHtml(item.tracking_number) + '</h3>';
        html += '<p><strong>User:</strong> ' + escapeHtml(item.username || 'Anonymous') + '</p>';
        html += '<p><strong>Status:</strong> ' + escapeHtml(status.replace(/_/g, ' ')) + '</p>';
        if (item.message) {
            html += '<p style="color: var(--ybt-text-muted); font-style:italic;">' + escapeHtml(item.message) + '</p>';
        }
        html += '</div>';

        $('#scan-results').prepend(html);
        if ($('#scan-results .card').length > 5) {
            $('#scan-results .card').last().remove();
        }
    }
})(jQuery);

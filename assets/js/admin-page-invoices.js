/**
 * YBT Packer — Invoices page logic
 * Extracted from admin-invoices.php inline <script> block.
 *
 * Handles: invoice listing with filters/pagination, detail modal, email/cancel/print/regenerate actions.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') return;

    var ajaxUrl = ybt_admin.ajax_url;
    var nonce = ybt_admin.nonce;
    var currentPage = 1;

    // escapeHtml → use shared YBT.escapeHtml from admin-events.js
    var escapeHtml = window.YBT ? window.YBT.escapeHtml : function (str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        });
    };

    function loadInvoices(page) {
        currentPage = page || 1;
        $('#invoices-loading').show();
        $('#invoices-table, #invoices-empty, #invoices-pagination').hide();

        $.post(ajaxUrl, {
            action: 'ybt_get_invoices',
            nonce: nonce,
            page: currentPage,
            status: $('#filter-status').val(),
            search: $('#filter-search').val()
        }, function (res) {
            $('#invoices-loading').hide();

            if (!res.success || !res.data.invoices.length) {
                $('#invoices-empty').show();
                $('#invoice-total-display').text('(0)');
                updateStats([], 0);
                return;
            }

            var invoices = res.data.invoices;
            var total = res.data.total;
            var pages = res.data.pages;

            $('#invoice-total-display').text('(' + total + ')');
            updateStats(invoices, total);

            var html = '';
            invoices.forEach(function (inv) {
                var statusClass = 'inv-status-' + inv.status;
                var dateFormatted = new Date(inv.date_created).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

                html += '<tr data-id="' + inv.id + '">';
                html += '<td><strong style="color:#047857;">' + escapeHtml(inv.invoice_number) + '</strong></td>';
                html += '<td>' + escapeHtml(inv.username || 'Anonymous') + '</td>';
                html += '<td><small class="text-muted">' + escapeHtml(inv.batch_id) + '</small></td>';
                html += '<td class="ybt-text-center">' + (inv.total_items || 0) + '</td>';
                html += '<td class="ybt-text-center">' + (inv.total_cartons || 0) + '</td>';
                html += '<td class="ybt-text-right ybt-font-bold">' + escapeHtml(inv.currency) + ' ' + parseFloat(inv.grand_total || 0).toFixed(2) + '</td>';
                html += '<td><span class="inv-status-badge ' + statusClass + '">' + escapeHtml(inv.status) + '</span></td>';
                html += '<td class="ybt-text-sm text-muted">' + dateFormatted + '</td>';
                html += '<td class="ybt-text-right"><div class="ybt-flex ybt-justify-end ybt-gap-1">';
                html += '<button class="ybt-btn ybt-btn-sm view-invoice" data-id="' + inv.id + '" title="View"><i class="fas fa-eye"></i></button>';
                html += '<button class="ybt-btn ybt-btn-sm print-invoice" data-id="' + inv.id + '" title="Print"><i class="fas fa-print"></i></button>';
                if (inv.status !== 'cancelled') {
                    html += '<button class="ybt-btn ybt-btn-sm email-invoice" data-id="' + inv.id + '" title="Email to User"><i class="fas fa-envelope"></i></button>';
                    html += '<button class="ybt-btn ybt-btn-sm ybt-btn-danger cancel-invoice" data-id="' + inv.id + '" title="Cancel"><i class="fas fa-times"></i></button>';
                }
                html += '</div></td></tr>';
            });

            $('#invoices-tbody').html(html);
            $('#invoices-table').show();

            if (pages > 1) {
                var pagHtml = '';
                for (var i = 1; i <= pages; i++) {
                    pagHtml += '<button class="ybt-btn ybt-btn-sm ' + (i === currentPage ? 'ybt-btn-primary' : 'ybt-btn-outline') + ' invoice-page-btn" data-page="' + i + '">' + i + '</button> ';
                }
                $('#invoices-pagination').html(pagHtml).show();
            }
        });
    }

    function updateStats(invoices, total) {
        $.post(ajaxUrl, {
            action: 'ybt_get_invoices',
            nonce: nonce,
            page: 1,
            status: '',
            search: '',
            limit: 99999
        }, function (res) {
            if (!res.success) return;
            var draft = 0, sent = 0, paid = 0;
            (res.data.invoices || []).forEach(function (inv) {
                if (inv.status === 'draft') draft++;
                else if (inv.status === 'sent') sent++;
                else if (inv.status === 'paid') paid++;
            });
            $('#stat-total').text(res.data.total || 0);
            $('#stat-draft').text(draft);
            $('#stat-sent').text(sent);
            $('#stat-paid').text(paid);
        });
    }

    // View Invoice Detail
    $(document).on('click', '.view-invoice', function () {
        var id = $(this).data('id');
        $.post(ajaxUrl, {
            action: 'ybt_view_invoice',
            nonce: nonce,
            invoice_id: id
        }, function (res) {
            if (!res.success) { alert(res.data); return; }
            var inv = res.data;
            var trackingItems = (inv.line_items || []).filter(function (i) { return i.type === 'tracking'; });
            var cartonItems = (inv.line_items || []).filter(function (i) { return i.type === 'carton'; });

            var html = '<div class="detail-grid">';
            html += detailItem('Invoice #', inv.invoice_number, 'green');
            html += detailItem('Status', '<span class="inv-status-badge inv-status-' + inv.status + '">' + escapeHtml(inv.status) + '</span>');
            html += detailItem('User', escapeHtml(inv.username || 'Anonymous'));
            html += detailItem('Batch', escapeHtml(inv.batch_id));
            html += detailItem('Items', inv.total_items);
            html += detailItem('Cartons', inv.total_cartons);
            html += detailItem('Weight', parseFloat(inv.total_weight).toFixed(2) + ' KG');
            html += detailItem('Total', escapeHtml(inv.currency) + ' ' + parseFloat(inv.grand_total).toFixed(2), 'green');
            html += '</div>';

            if (inv.shipping_address) {
                html += '<div class="detail-address"><div class="label">Shipping Address</div>';
                html += '<div class="value">' + escapeHtml(inv.shipping_address).replace(/\n/g, '<br>') + '</div></div>';
            }

            if (trackingItems.length) {
                html += '<p class="detail-section-label">📦 Tracking Numbers:</p><div class="detail-tracking-list">';
                trackingItems.forEach(function (ti) {
                    html += '<span class="tag">' + escapeHtml(ti.tracking_number) + '</span>';
                });
                html += '</div>';
            }

            if (cartonItems.length) {
                html += '<p class="detail-section-label" style="margin-top:16px;">📋 Carton Breakdown:</p>';
                html += '<table class="detail-carton-table"><thead><tr><th>Carton</th><th style="text-align:right;">Weight</th><th style="text-align:right;">Amount</th></tr></thead><tbody>';
                cartonItems.forEach(function (ci) {
                    html += '<tr><td>Carton ' + ci.carton_number + '</td>';
                    html += '<td style="text-align:right;">' + parseFloat(ci.weight_kg || 0).toFixed(2) + ' KG</td>';
                    html += '<td>' + escapeHtml(ci.currency || 'CNY') + ' ' + parseFloat(ci.amount || 0).toFixed(2) + '</td></tr>';
                });
                html += '</tbody></table>';
            }

            html += '<div class="detail-actions">';
            html += '<button class="ybt-btn ybt-btn-primary print-invoice" data-id="' + inv.id + '"><i class="fas fa-print me-1"></i>Print</button>';
            if (inv.status !== 'cancelled') {
                html += '<button class="ybt-btn ybt-btn-secondary email-invoice" data-id="' + inv.id + '"><i class="fas fa-envelope me-1"></i>Email</button>';
                html += '<button class="ybt-btn ybt-btn-secondary regenerate-invoice" data-id="' + inv.id + '"><i class="fas fa-sync me-1"></i>Regenerate</button>';
            }
            html += '</div>';

            $('#invoice-detail-content').html(html);
            $('#invoice-detail-modal').css('display', 'flex').show();
        });
    });

    function detailItem(label, value, color) {
        return '<div class="detail-item"><div class="label">' + label + '</div><div class="value ' + (color || '') + '">' + value + '</div></div>';
    }

    // Email Invoice
    $(document).on('click', '.email-invoice', function () {
        var id = $(this).data('id');
        if (!confirm('Send invoice to user via email?')) return;
        $.post(ajaxUrl, { action: 'ybt_email_invoice', nonce: nonce, invoice_id: id }, function (res) {
            alert(res.success ? 'Invoice emailed!' : (res.data || 'Failed'));
            if (res.success) loadInvoices(currentPage);
        });
    });

    // Cancel Invoice
    $(document).on('click', '.cancel-invoice', function () {
        var id = $(this).data('id');
        if (!confirm('Cancel this invoice?')) return;
        $.post(ajaxUrl, { action: 'ybt_delete_invoice', nonce: nonce, invoice_id: id }, function (res) {
            if (res.success) loadInvoices(currentPage);
            else alert(res.data || 'Failed');
        });
    });

    // Print Invoice
    $(document).on('click', '.print-invoice', function () {
        var id = $(this).data('id');
        if (!id) return;
        var $form = $('<form>', { method: 'POST', action: ajaxUrl });
        $form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_generate_invoice_pdf' }));
        $form.append($('<input>', { type: 'hidden', name: 'nonce', value: nonce }));
        $form.append($('<input>', { type: 'hidden', name: 'invoice_id', value: id }));
        $('body').append($form);
        $form.submit();
        $form.remove();
    });

    // Regenerate Invoice
    $(document).on('click', '.regenerate-invoice', function () {
        var id = $(this).data('id');
        if (!confirm('Cancel current invoice and generate a new one?')) return;
        $.post(ajaxUrl, { action: 'ybt_regenerate_invoice', nonce: nonce, invoice_id: id }, function (res) {
            if (res.success) {
                alert('Invoice regenerated!');
                $('.close-modal').click();
                loadInvoices(1);
            } else alert(res.data || 'Failed');
        });
    });

    // Filters
    $(document).on('click', '#apply-filters', function () { loadInvoices(1); });
    $(document).on('click', '#clear-filters', function () {
        $('#filter-status').val('');
        $('#filter-search').val('');
        loadInvoices(1);
    });
    $(document).on('click', '#refresh-invoices', function () { loadInvoices(currentPage); });

    // Pagination
    $(document).on('click', '.invoice-page-btn', function () {
        loadInvoices($(this).data('page'));
    });

    // Modal close
    $(document).on('click', '.close-modal', function () { $('.ybt-modal-overlay').hide(); });

    // Initial load
    loadInvoices(1);
})(jQuery);

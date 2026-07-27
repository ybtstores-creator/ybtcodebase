/**
 * YBT Packer — Manage Cartons page logic
 * Extracted from admin-manage-cartons.php inline <script> block.
 *
 * Handles: image fullscreen, payment evidence modal, confirm payment, batch details modal.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            ajax_url: typeof ajaxurl !== 'undefined' ? ajaxurl : ''
        };
    }

    // YBT namespace — use shared utilities from admin-events.js
    window.YBT = window.YBT || {};
    if (!window.YBT.escapeHtml) {
        window.YBT.escapeHtml = function (text) {
            if (!text) return '';
            return String(text).replace(/[&<>"']/g, function (s) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
            });
        };
    }
    if (!window.YBT.escapeHtmlAttr) {
        window.YBT.escapeHtmlAttr = function (text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        };
    };

    // --- Image Fullscreen ---
    window.openImageFullscreen = function (src) {
        if (!src) return;
        var $modal = $('#custom-image-modal');
        var $img = $modal.find('img');

        if ($modal.length === 0) {
            $modal = $('<div id="custom-image-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:100000; align-items:center; justify-content:center; cursor:pointer;"></div>');
            $img = $('<img id="custom-image-view" style="max-width:90%; max-height:90%; border-radius:8px; box-shadow: 0 0 20px rgba(0,0,0,0.5);">');
            $modal.append($img);
            $('body').append($modal);
            $modal.click(function () { $(this).fadeOut(200); });
        }

        $img.attr('src', src);
        $modal.css('display', 'flex').hide().fadeIn(200);
    };

    // --- View Payment Evidence ---
    $(document).on('click', '.view-payment-evidence', function () {
        var imagesRaw = $(this).data('images');
        if (!imagesRaw) return;
        var images = String(imagesRaw).split(',');
        var html = '';
        images.forEach(function (img) {
            var trimmedImg = img.trim();
            if (trimmedImg) {
                var safeImg = YBT.escapeHtmlAttr(trimmedImg);
                html += '<div class="mb-3 p-3 bg-white border rounded">' +
                    '<img src="' + safeImg + '" class="img-fluid rounded mb-2" style="max-height:400px; display:block; margin:0 auto;">' +
                    '<br><a href="' + safeImg + '" target="_blank" class="button button-primary">Download Original</a></div>';
            }
        });
        var $gallery = $('#payment-evidence-gallery, #payment-evidence-modal #payment-evidence-gallery');
        $gallery.html(html || '<p class="text-muted">No evidence found.</p>');

        var bsModalEl = document.getElementById('paymentEvidenceModal');
        if (bsModalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(bsModalEl).show();
        } else {
            $('#payment-evidence-modal').css('display', 'flex').show();
        }
    });

    $(document).on('click', '.close-payment-modal', function () { $('#payment-evidence-modal').hide(); });

    // --- Confirm Payment ---
    $(document).on('click', '.confirm-carton-payment', function () {
        var batchId = $(this).data('batch');
        var $btn = $(this);

        if (confirm('Mark this batch as completely PAID?')) {
            $.post(ybt_admin.ajax_url, {
                action: 'ybt_confirm_carton_payment',
                nonce: ybt_admin.nonce,
                batch_id: batchId
            }, function (res) {
                if (res.success) {
                    $btn.closest('td, .mt-1').html('<span class="badge" style="background: rgba(11, 122, 112, 0.15) !important; color: #0B7A70 !important; border: none;"><i class="fas fa-check me-1"></i> Paid</span>');
                } else {
                    alert('Error: ' + (res.data || 'Unknown error'));
                }
            }).fail(function () { alert('Server error while confirming payment.'); });
        }
    });

    // --- View Details ---
    $(document).on('click', '.view-batch-details', function () {
        var batchId = $(this).data('batch-id');
        var $container = $('#cartons-container');
        $container.html('<div class="text-center p-4"><div class="spinner-border text-primary" role="status"></div><p>Loading details...</p></div>');

        var bsModalEl = document.getElementById('cartonDetailsModal');
        if (bsModalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(bsModalEl).show();
        } else {
            $('#carton-modal').css('display', 'flex').show();
        }

        $.post(ybt_admin.ajax_url, {
            action: 'ybt_get_carton_details',
            nonce: ybt_admin.nonce,
            batch_id: batchId
        }, function (res) {
            if (res.success && res.data && res.data.length > 0) {
                var html = '<div class="row g-3" style="max-height:60vh; overflow-y:auto; padding:5px;">';
                res.data.forEach(function (carton) {
                    var safeNum = YBT.escapeHtml(carton.carton_number);
                    var safeWeight = YBT.escapeHtml(carton.weight_kg);
                    var safeAmount = YBT.escapeHtml(carton.payment_amount);
                    var safeCurrency = YBT.escapeHtml(carton.payment_currency);

                    html += '<div class="col-md-6 mb-3"><div class="card h-100 border shadow-sm ybt-glass-card">' +
                        '<div class="card-header fw-bold" style="color: #0B7A70 !important;">' +
                        '<i class="fas fa-box me-1"></i> Carton ' + (safeNum || 'N/A') + '</div>' +
                        '<div class="card-body">' +
                        '<p class="mb-1"><strong>Weight:</strong> ' + safeWeight + ' kg</p>' +
                        '<p class="mb-1"><strong>Cost:</strong> ' + safeAmount + ' ' + safeCurrency + '</p>';

                    if (carton.carton_image) {
                        var cartonImages = String(carton.carton_image).split(',');
                        html += '<div class="mt-2 text-center d-flex gap-2 flex-wrap justify-content-center">';
                        cartonImages.forEach(function (cimg) {
                            if (cimg.trim()) {
                                var safeCImg = YBT.escapeHtmlAttr(cimg.trim());
                                html += '<a href="' + safeCImg + '" target="_blank"><img src="' + safeCImg + '" class="img-fluid rounded border" style="width:80px; height:80px; object-fit:cover; border-color: rgba(0,0,0,0.06) !important;"></a>';
                            }
                        });
                        html += '</div>';
                    }
                    html += '</div></div></div>';
                });
                html += '</div>';
                $container.html(html);
            } else {
                $container.html('<p class="text-center p-4" style="color: var(--ybt-text-muted);">No detailed carton data found for this batch.</p>');
            }
        }).fail(function () {
            $container.html('<p class="text-center p-4" style="color: #dc3545;">Server error loading details.</p>');
        });
    });

    $(document).on('click', '.close-carton-modal', function () { $('#carton-modal').hide(); });
})(jQuery);

/**
 * YBT Packer — Centralized Event Delegation Module
 * Replaces inline onclick/onsubmit handlers with data-attribute delegation.
 * Addresses audit items M26 (inline script blocks) and M27 (inline event handlers).
 *
 * Usage in HTML:
 *   <button data-action="close-modal" data-target="myModal">Close</button>
 *   <button data-action="confirm-delete" data-url="..." data-confirm="Delete this?">Delete</button>
 *   <button data-action="submit-form" data-form="myForm">Save</button>
 *   <a data-action="open-link" data-href="..." target="_blank">Open</a>
 *   <button data-action="reload-page">Refresh</button>
 *   <button data-action="copy-text" data-copy-target="sourceId">Copy</button>
 */
/* global jQuery, ybt_admin */
(function ($) {
    'use strict';

    // =====================================================================
    // SHARED HTML ESCAPING UTILITY
    // =====================================================================
    // Centralized escapeHtml — referenced by all admin-page-*.js files.
    // Defined once to avoid duplication across 9+ page-specific scripts.
    window.YBT = window.YBT || {};
    window.YBT.escapeHtml = function (text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        });
    };
    window.YBT.escapeHtmlAttr = function (text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    };
    // Alias for backward compatibility in files that reference escapeHtml directly
    window.escapeHtml = window.YBT.escapeHtml;

    // =====================================================================
    // GENERIC ACTION DELEGATION
    // =====================================================================
    $(document).on('click', '[data-action]', function (e) {
        var $el = $(this);
        var action = $el.data('action');

        switch (action) {

            // --- Modal / Overlay ---
            case 'close-modal':
                e.preventDefault();
                var target = $el.data('target');
                if (target) {
                    $('#' + target).fadeOut(200);
                } else {
                    $el.closest('.ybt-modal-overlay').fadeOut(200);
                }
                break;

            case 'close-overlay':
                e.preventDefault();
                $el.closest('.ybt-modal-overlay').fadeOut(200);
                break;

            // --- Navigation ---
            case 'reload-page':
                e.preventDefault();
                location.reload();
                break;

            case 'go-back':
                e.preventDefault();
                history.back();
                break;

            case 'open-link':
                e.preventDefault();
                var href = $el.data('href') || $el.attr('href');
                var linkTarget = $el.attr('target') || '_blank';
                if (href) window.open(href, linkTarget);
                break;

            // --- Clipboard ---
            case 'copy-text':
                e.preventDefault();
                var copySource = $el.data('copy-target');
                var textToCopy = '';
                if (copySource) {
                    textToCopy = $('#' + copySource).text() || $('#' + copySource).val() || '';
                } else {
                    textToCopy = $el.data('copy') || $el.text();
                }
                if (navigator.clipboard && textToCopy) {
                    navigator.clipboard.writeText(textToCopy).then(function () {
                        $el.addClass('ybt-copied');
                        setTimeout(function () { $el.removeClass('ybt-copied'); }, 1500);
                    });
                }
                break;

            // --- Confirmation actions ---
            case 'confirm-delete':
                e.preventDefault();
                var deleteMsg = $el.data('confirm') || 'Are you sure you want to delete this?';
                if (!confirm(deleteMsg)) return;
                var deleteUrl = $el.data('url');
                if (deleteUrl) {
                    window.location.href = deleteUrl;
                }
                break;

            // --- Print ---
            case 'print':
                e.preventDefault();
                window.print();
                break;

            // --- Toggle visibility ---
            case 'toggle':
                e.preventDefault();
                var toggleTarget = $el.data('target');
                if (toggleTarget) {
                    $(toggleTarget).slideToggle(200);
                }
                break;

            // --- Show/hide banner ---
            case 'dismiss-banner':
                e.preventDefault();
                $el.closest('.ybt-update-banner, [id*="Banner"]').hide();
                break;

            // --- Close popup (dashboard) ---
            case 'close-popup':
                e.preventDefault();
                var popupId = $el.data('popup') || $el.closest('[id*="popup"]').attr('id');
                if (popupId) {
                    var $popup = $('#' + popupId);
                    $popup.fadeOut(200);
                    // Save dismiss state if data-msg-hash is present
                    var msgHash = $el.data('msg-hash');
                    if (msgHash && typeof localStorage !== 'undefined') {
                        localStorage.setItem('ybt_notice_seen', msgHash);
                    }
                }
                break;

            // --- Clear filter form fields ---
            case 'clear-filters':
                e.preventDefault();
                var filterContainer = $el.data('container') ? $($el.data('container')) : $el.closest('.ybt-card, .card-body, form');
                if (filterContainer.length) {
                    filterContainer.find('select').val('');
                    filterContainer.find('input[type="text"], input[type="search"]').val('');
                }
                break;

            // --- Submit filter form ---
            case 'apply-filters':
                e.preventDefault();
                var filterForm = $el.data('form') ? $('#' + $el.data('form')) : $el.closest('form');
                if (filterForm.length && filterForm.is('form')) {
                    filterForm.trigger('submit');
                } else {
                    // Build URL from filter fields — map IDs to query param names
                    var idToParam = { statusFilter: 'status', shippingMethodFilter: 'shipping_method', userFilter: 'username', imagesFilter: 'has_images', searchInput: 's' };
                    var params = new URLSearchParams();
                    var filterParent = $el.data('container') ? $($el.data('container')) : $el.closest('.ybt-card, .card-body');
                    if (filterParent.length) {
                        filterParent.find('select, input[type="text"], input[type="search"]').each(function() {
                            var $f = $(this);
                            var paramName = $f.attr('name') || idToParam[$f.attr('id')] || $f.attr('id');
                            var val = $f.val();
                            if (paramName && val) params.set(paramName, val);
                        });
                    }
                    var qs = params.toString();
                    window.location.href = window.location.pathname + (qs ? '?' + qs : '');
                }
                break;

            // --- Open popup ---
            case 'open-popup':
                e.preventDefault();
                var openTarget = $el.data('popup');
                if (openTarget) {
                    $('#' + openTarget).css('display', 'flex').hide().fadeIn(300);
                }
                break;

            default:
                // Unknown action — allow default behavior
                break;
        }
    });

    // =====================================================================
    // FORM SUBMISSION VIA DATA ATTRIBUTES
    // =====================================================================
    $(document).on('click', '[data-action="submit-form"]', function (e) {
        e.preventDefault();
        var formId = $(this).data('form');
        if (formId) {
            $('#' + formId).trigger('submit');
        }
    });

    // =====================================================================
    // MODAL OVERLAY CLICK-TO-CLOSE
    // =====================================================================
    $(document).on('click', '.ybt-modal-overlay', function (e) {
        if (e.target === this) {
            $(this).fadeOut(200);
        }
    });

    // =====================================================================
    // ESCAPE KEY CLOSES MODALS
    // =====================================================================
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') {
            $('.ybt-modal-overlay:visible').fadeOut(200);
        }
    });

    // =====================================================================
    // AUTO-CAPITALIZE TRACKING NUMBERS
    // =====================================================================
    $(document).on('input', '.ybt-auto-upper, input[name*="tracking"]', function () {
        var start = this.selectionStart;
        var end = this.selectionEnd;
        this.value = this.value.toUpperCase();
        this.setSelectionRange(start, end);
    });

    // =====================================================================
    // OPEN IMAGE FULLSCREEN (replaces inline onclick)
    // =====================================================================
    $(document).on('click', '[data-action="open-image-fullscreen"]', function (e) {
        e.preventDefault();
        var src = $(this).data('src');
        if (!src) return;
        // URL scheme validation
        try {
            var url = new URL(src);
            if (url.protocol !== 'http:' && url.protocol !== 'https:') return;
        } catch (err) { return; }
        if (typeof window.openImageFullscreen === 'function') {
            window.openImageFullscreen(src);
        }
    });

    // =====================================================================
    // AUTO-DISMISS SUCCESS NOTICES AFTER 5 SECONDS
    // =====================================================================
    $(function () {
        $('.notice-success, .updated').each(function () {
            var $notice = $(this);
            setTimeout(function () { $notice.fadeOut(500); }, 5000);
        });
    });

})(jQuery);

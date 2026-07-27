/**
 * YBT Packer — Payment Evidence page logic
 * Extracted from admin-payment-evidence.php inline <script> block.
 *
 * Handles: carton toggle, payment image preview modal, fullscreen viewer, modal close.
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

    // Toggle cartons visibility
    window.toggleCartons = function (id) {
        var el = document.getElementById('cartons-' + id);
        if (el) el.style.display = (el.style.display === 'none') ? 'block' : 'none';
    };

    // Show payment image in modal
    window.showPaymentImage = function (src) {
        if (!src) return;
        var container = document.getElementById('payment-preview-container');
        if (!container) return;
        container.innerHTML = '';

        var img = document.createElement('img');
        img.src = src;
        img.style.cssText = 'max-width: 100%; max-height: 60vh; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);';
        container.appendChild(img);

        var div = document.createElement('div');
        div.className = 'mt-3';

        var openLink = document.createElement('a');
        openLink.href = src;
        openLink.target = '_blank';
        openLink.className = 'button button-primary';
        openLink.textContent = 'Open Full Size';
        div.appendChild(openLink);

        var downloadLink = document.createElement('a');
        downloadLink.href = src;
        downloadLink.download = '';
        downloadLink.className = 'button';
        downloadLink.textContent = 'Download';
        div.appendChild(downloadLink);

        container.appendChild(div);

        var modal = document.querySelector('#payment-viewer-modal');
        if (modal) modal.style.display = 'flex';
    };

    // Fullscreen image viewer
    window.openFullscreen = function (src) {
        if (!src) return;
        var modal = document.createElement('div');
        modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.9);z-index:10000;display:flex;align-items:center;justify-content:center;cursor:zoom-out;';

        var img = document.createElement('img');
        img.src = src;
        img.style.cssText = 'max-width:95%;max-height:95%;border-radius:4px;';
        modal.appendChild(img);

        modal.onclick = function () { document.body.removeChild(modal); };
        document.body.appendChild(modal);
    };

    // Modal close
    $(document).on('click', '.close-modal', function () {
        $('.ybt-modal-overlay').hide();
    });

    // data-action handlers for payment evidence page
    $(document).on('click', '[data-action="toggle-cartons"]', function () {
        var id = $(this).data('id');
        if (typeof toggleCartons === 'function') toggleCartons(id);
    });

    $(document).on('click', '[data-action="show-payment"]', function () {
        var src = $(this).data('src');
        if (typeof showPaymentImage === 'function') showPaymentImage(src);
    });

    $(document).on('click', '[data-action="open-fullscreen"]', function () {
        var src = $(this).data('src');
        if (typeof openFullscreen === 'function') openFullscreen(src);
    });
})(jQuery);

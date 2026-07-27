/**
 * YBT Tracking Management — Page JavaScript
 * Extracted from inline script in admin-manage-tracking.php
 */
/* global jQuery, ybt_admin */
(function($) {
    'use strict';

    if (typeof ybt_admin === 'undefined') {
        window.ybt_admin = {
            nonce: '',
            ajax_url: (typeof ajaxurl !== 'undefined') ? ajaxurl : ''
        };
    }

    /** HTML entity encoder for safe DOM insertion */
    var eH = function(u) {
        return u ? String(u).replace(/[&<>"']/g, function(s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[s];
        }) : '';
    };

    // Fullscreen image viewer. The global [data-fullscreen] click delegate in
    // admin-shell.js calls window.openImageFullscreen(); it isn't defined on this
    // page otherwise, so image thumbnails would do nothing when clicked. Only allow
    // http(s) URLs to avoid javascript:/data: injection via a crafted image value.
    window.openImageFullscreen = function(src) {
        if (!src || !/^https?:\/\//i.test(String(src))) return;
        var $modal = $('#ybt-tm-imgview');
        if (!$modal.length) {
            $modal = $('<div id="ybt-tm-imgview" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.9);z-index:100000;align-items:center;justify-content:center;cursor:zoom-out;"><img alt="" style="max-width:92%;max-height:92%;border-radius:10px;box-shadow:0 0 30px rgba(0,0,0,0.6);"></div>');
            $('body').append($modal);
            $modal.on('click', function() { $(this).fadeOut(150); });
        }
        $modal.find('img').attr('src', src);
        $modal.css('display', 'flex').hide().fadeIn(150);
    };

    // Close the viewer on Escape.
    $(document).on('keydown.ybtimgview', function(e) {
        if (e.key === 'Escape') $('#ybt-tm-imgview').fadeOut(150);
    });

    var SK = 'ybt_tm_sel';

    function load() { try { return JSON.parse(localStorage.getItem(SK)) || []; } catch(e) { return []; } }
    function save(i) { localStorage.setItem(SK, JSON.stringify(i)); upd(); }
    function clr() { localStorage.removeItem(SK); upd(); $('.ic,#sel-all').prop('checked', false); }
    function upd() { var c = load().length; $('#sel-count').text(c); c > 0 ? $('#sel-bar').addClass('vis') : $('#sel-bar').removeClass('vis'); }
    function tog(id, chk) { var i = load(), n = parseInt(id); if (isNaN(n)) return; if (chk) { if (i.indexOf(n) === -1) i.push(n); } else { i = i.filter(function(x) { return x !== n; }); } save(i); }
    function rest() { var i = load(); $('.ic').each(function() { if (i.indexOf(parseInt($(this).val())) !== -1) $(this).prop('checked', true); }); upd(); }

    $(function() {
        rest();
        $(document).on('change', '.ic', function() { tog($(this).val(), $(this).is(':checked')); checkA(); });
        $('#sel-all').change(function() { $('.ic').prop('checked', $(this).prop('checked')); var i = load(); $('.ic').each(function() { var id = parseInt($(this).val()); if (isNaN(id)) return; if ($(this).prop('checked')) { if (i.indexOf(id) === -1) i.push(id); } else { i = i.filter(function(x) { return x !== id; }); } }); save(i); });
        function checkA() { var t = $('.ic').length, c = $('.ic:checked').length; $('#sel-all').prop('checked', t > 0 && t === c); }
        $('#sel-clear').click(function() { if (confirm('Clear?')) clr(); });

        // Filters
        $('#f-toggle').click(function() { $('#f-body').toggleClass('open'); $('#f-chev').toggleClass('open'); });

        // Inline edit
        $('.ic-input').change(function() { var id = $(this).data('id'), v = $(this).val(); if (!id || isNaN(v)) return; $.post(ybt_admin.ajax_url, { action: 'ybt_update_item_details', nonce: ybt_admin.nonce, tracking_id: id, field: 'item_count', value: v }).fail(function() { alert('Failed to update item count.'); }); });

        // Bulk
        $('#bulk-sel').change(function() { $(this).val() === 'assign_user' ? $('#bulk-u-box').show() : $('#bulk-u-box').hide(); });
        $('#bulk-apply').click(function() {
            var a = $('#bulk-sel').val(), s = load(); if (!s.length) { alert('Select items first.'); return; }
            if (a === 'assign_user') { var u = $('#bulk-uname').val(); if (!u) { alert('Enter username.'); return; } if (confirm('Assign ' + s.length + '?')) { $.post(ybt_admin.ajax_url, { action: 'ybt_bulk_assign_user', nonce: ybt_admin.nonce, tracking_ids: s.join(','), username: u }, function(r) { if (r.success) { alert(eH(r.data)); clr(); location.reload(); } else alert(eH(r.data)); }).fail(function() { alert('Server error. Please try again.'); }); } return; }
            if (a === 'delete') { if (confirm('Delete ' + s.length + '?')) { $.post(ybt_admin.ajax_url, { action: 'ybt_bulk_delete_items', nonce: ybt_admin.nonce, tracking_ids: s.join(',') }, function(r) { if (r.success) { alert('Deleted'); clr(); location.reload(); } else alert(eH(r.data)); }).fail(function() { alert('Server error. Please try again.'); }); } return; }
            var st = ''; if (a === 'received') st = 'received'; else if (a === 'packed') st = 'packed'; else if (a === 'completed') st = 'completed';
            if (st && confirm('Update ' + s.length + '?')) { $.post(ybt_admin.ajax_url, { action: 'ybt_bulk_update_status', nonce: ybt_admin.nonce, tracking_ids: s.join(','), status: st }, function(r) { if (r.success) { clr(); location.reload(); } else alert(r.data); }).fail(function() { alert('Server error. Please try again.'); }); }
        });

        // Single move
        $(document).on('click', '.mv', function() { var id = $(this).data('id'), st = $(this).data('st'); if (confirm('Mark as ' + st + '?')) { $.post(ybt_admin.ajax_url, { action: 'ybt_update_status', nonce: ybt_admin.nonce, tracking_id: id, status: st }, function(r) { if (r.success) location.reload(); else alert(eH(r.data)); }).fail(function() { alert('Server error. Please try again.'); }); } });
        $(document).on('click', '.del', function() { var id = $(this).data('id'); if (!id) { alert('Invalid.'); return; } if (confirm('Delete #' + id + '?')) { $.post(ybt_admin.ajax_url, { action: 'ybt_delete_tracking_item', nonce: ybt_admin.nonce, id: id }, function(r) { if (r.success) { alert('Deleted'); location.reload(); } else alert('Error: ' + eH(r.data || 'Unknown')); }).fail(function() { alert('Error.'); }); } });

        // Export CSV
        $('#exp-csv').click(function() {
            var $form = $('<form>', { method: 'POST', action: ybt_admin.ajax_url });
            $form.append($('<input>', { type: 'hidden', name: 'action', value: 'ybt_export_data' }));
            $form.append($('<input>', { type: 'hidden', name: 'nonce', value: ybt_admin.nonce }));
            $form.append($('<input>', { type: 'hidden', name: 'status', value: $('select[name="status"]').val() || '' }));
            $form.append($('<input>', { type: 'hidden', name: 'user', value: $('select[name="user"]').val() || '' }));
            $form.append($('<input>', { type: 'hidden', name: 'shipping_method', value: $('select[name="shipping_method"]').val() || '' }));
            $form.append($('<input>', { type: 'hidden', name: 'search', value: $('input[name="search"]').val() || '' }));
            $form.append($('<input>', { type: 'hidden', name: 'date_from', value: $('input[name="date_from"]').val() || '' }));
            $form.append($('<input>', { type: 'hidden', name: 'date_to', value: $('input[name="date_to"]').val() || '' }));
            $('body').append($form);
            $form.submit();
            $form.remove();
        });

        // Export PDF
        $('#gen-pdf').click(function() {
            var p = new URLSearchParams({
                action: 'ybt_admin_generate_tracking_pdf', nonce: ybt_admin.nonce,
                status: $('select[name="status"]').val() || '', user: $('select[name="user"]').val() || '',
                shipping_method: $('select[name="shipping_method"]').val() || '', search: $('input[name="search"]').val() || '',
                autoprint: '1'
            });
            window.open(ybt_admin.ajax_url + '?' + p.toString(), '_blank');
        });

        // Modals
        $('.cm').click(function() { $('.ybt-tm-ov').hide(); });
        $('.ybt-tm-ov').click(function(e) { if ($(e.target).hasClass('ybt-tm-ov')) $(this).hide(); });
        $('.up-img').off('click.ybt').on('click.ybt', function() { $('#up-tid').val($(this).data('id')); $('#m-upload').css('display', 'flex'); });
        // .off().on() makes the binding idempotent so a stale/duplicate handler (e.g. an
        // older inline copy left in a cached page) can't double-fire; the in-flight flag
        // stops two concurrent uploads racing on the same row's images column.
        $('#f-upload').off('submit.ybt').on('submit.ybt', function(e) {
            e.preventDefault();
            var $form = $(this);
            if ($form.data('busy')) return;
            var f = $('#up-files')[0].files;
            if (!f || !f.length) { alert('Please select at least one image.'); return; }
            $form.data('busy', true);
            var $btn = $('button[type="submit"][form="f-upload"]').prop('disabled', true);
            var fd = new FormData(); fd.append('action', 'ybt_upload_image'); fd.append('nonce', ybt_admin.nonce); fd.append('tracking_id', $('#up-tid').val());
            for (var i = 0; i < f.length; i++) fd.append('images[]', f[i]);
            $.ajax({ url: ybt_admin.ajax_url, type: 'POST', data: fd, processData: false, contentType: false,
                success: function(r) { if (r && r.success) { alert('Uploaded'); location.reload(); } else { alert(eH(r && r.data ? (r.data.message || r.data) : 'Upload failed')); } },
                error: function(x) { alert('Upload failed (' + ((x && x.status) || 'network') + '). Please try again.'); },
                complete: function() { $form.data('busy', false); $btn.prop('disabled', false); } });
        });
        $(document).on('click', '.view-imgs', function(e) {
            e.stopPropagation(); var raw = $(this).data('imgs'); if (!raw) return; var imgs = String(raw).split(','), h = '';
            imgs.forEach(function(t) { var x = t.trim(); if (x) h += '<div style="margin-bottom:12px;padding:10px;border:1px solid var(--ybt-border);border-radius:12px;background:rgba(248,250,252,0.5);"><img src="' + eH(x) + '" data-fullscreen="' + eH(x) + '" title="Click to view full size" style="max-width:100%;max-height:280px;display:block;margin:0 auto 10px;border-radius:8px;cursor:zoom-in;"><a href="' + eH(x) + '" target="_blank" rel="noopener" style="font-size:11px;color:var(--ybt-primary);text-decoration:none;">Open original</a></div>'; });
            $('#gallery').html(h || '<p style="color:var(--ybt-text-muted);">No images.</p>'); $('#m-viewer').css('display', 'flex');
        });
        $(document).on('click', '.ei-edit', function() { $('#ei-tid').val($(this).data('tid')); $('#ei-old').val($(this).data('url')); $('#ei-preview').attr('src', $(this).data('url')); $('#m-edit-img').css('display', 'flex'); });
        $('#f-edit-img').off('submit.ybt').on('submit.ybt', function(e) {
            e.preventDefault();
            var $form = $(this);
            if ($form.data('busy')) return;
            var nf = $('#ei-new')[0].files[0];
            if (!nf) { alert('Please choose a replacement image.'); return; }
            $form.data('busy', true);
            var $btn = $('button[type="submit"][form="f-edit-img"]').prop('disabled', true);
            var fd = new FormData(); fd.append('action', 'ybt_edit_image'); fd.append('nonce', ybt_admin.nonce); fd.append('tracking_id', $('#ei-tid').val()); fd.append('old_image_url', $('#ei-old').val()); fd.append('new_image', nf);
            $.ajax({ url: ybt_admin.ajax_url, type: 'POST', data: fd, processData: false, contentType: false,
                success: function(r) { if (r && r.success) { alert('Updated.'); location.reload(); } else { alert('Error: ' + eH(r && r.data ? (r.data.message || r.data) : 'Update failed')); } },
                error: function(x) { alert('Update failed (' + ((x && x.status) || 'network') + '). Please try again.'); },
                complete: function() { $form.data('busy', false); $btn.prop('disabled', false); } });
        });

        // Cartons
        $('#bulk-cartons').click(function() { var s = load(); if (!s.length) { alert('Select items first.'); return; } $('#ac-ids').val(s.join(',')); $('#ac-count').text(s.length); $('#m-cartons').css('display', 'flex'); });
        $('#f-cartons').submit(function(e) {
            e.preventDefault(); var fd = new FormData(this); fd.append('action', 'ybt_attach_cartons_to_ids_v2'); fd.append('nonce', ybt_admin.nonce); fd.append('tracking_ids', $('#ac-ids').val());
            var c = parseInt($('#ac-n').val()), w = parseFloat($('#ac-w').val()), p = parseFloat($('#ac-p').val()), cur = $('#ac-c').val();
            if (c > 0 && !isNaN(w) && !isNaN(p)) { var wp = (w / c).toFixed(2), pp = (p / c).toFixed(2), cd = []; for (var i = 0; i < c; i++) cd.push({ weight: wp, amount: pp, currency: cur }); fd.append('carton_data', JSON.stringify(cd)); }
            $.ajax({ url: ybt_admin.ajax_url, type: 'POST', data: fd, processData: false, contentType: false, success: function(r) { if (r.success) { alert('Done!'); clr(); location.reload(); } else alert('Error: ' + eH(r.data)); }, error: function() { alert('Server error. Please try again.'); } });
        });

        // View Selected
        $('#sel-view').click(function() {
            var ids = load(); if (!ids.length) { $('#sel-list').html('<p style="color:var(--ybt-text-muted);text-align:center;">None</p>'); } else {
                $('#sel-list').html('<p style="color:var(--ybt-text-muted);text-align:center;">Loading...</p>');
                $.post(ybt_admin.ajax_url, { action: 'ybt_get_tracking_details_batch', nonce: ybt_admin.nonce, tracking_ids: ids.join(',') }, function(r) {
                    if (r.success) { var h = '<table class="ybt-tm-tbl"><thead><tr><th>Tracking</th><th>User</th><th></th></tr></thead><tbody>'; r.data.forEach(function(i) { h += '<tr><td><strong>' + eH(i.tracking_number) + '</strong></td><td>' + eH(i.username) + '</td><td><button class="ybt-btn ybt-btn-sm ybt-btn-outline rm-sel" data-id="' + i.id + '" style="color:var(--ybt-danger);border-color:var(--ybt-danger);"><i class="fas fa-times"></i></button></td></tr>'; }); h += '</tbody></table>'; $('#sel-list').html(h); } else { $('#sel-list').html('<p style="color:var(--ybt-danger);text-align:center;">Failed.</p>'); }
                });
            }
            $('#m-selected').css('display', 'flex');
        });
        $(document).on('click', '.rm-sel', function() { var id = $(this).data('id'); tog(id, false); $('input.ic[value="' + id + '"]').prop('checked', false); $(this).closest('tr').fadeOut(function() { $(this).remove(); }); if (!load().length) $('.cm').click(); });

        // AJAX User Search (lazy-loading dropdown)
        var userSearchTimer = null;
        $(document).on('input', '.ybt-tm-user-search-input', function() {
            var $input = $(this), query = $input.val().trim(), $results = $input.siblings('.ybt-tm-user-search-results');
            clearTimeout(userSearchTimer);
            if (query.length < 2) { $results.removeClass('open').empty(); return; }
            userSearchTimer = setTimeout(function() {
                $results.addClass('open').html('<div class="ybt-tm-user-search-loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>');
                $.post(ybt_admin.ajax_url, { action: 'ybt_search_users', nonce: ybt_admin.nonce, query: query }, function(r) {
                    if (r.success && r.data && r.data.length) {
                        var h = '<div class="ybt-tm-user-search-item" data-value=""><span style="color:var(--ybt-text-muted);">All Users</span></div>';
                        r.data.forEach(function(u) { h += '<div class="ybt-tm-user-search-item" data-value="' + eH(u.user_login) + '"><div class="ybt-tm-av">' + eH(u.display_name.charAt(0).toUpperCase()) + '</div><span>' + eH(u.display_name) + ' (' + eH(u.user_login) + ')' + (u.custom_id ? ' [' + eH(u.custom_id) + ']' : '') + '</span></div>'; });
                        $results.html(h);
                    } else {
                        $results.html('<div class="ybt-tm-user-search-loading">No users found</div>');
                    }
                }).fail(function() { $results.html('<div class="ybt-tm-user-search-loading">Search failed</div>'); });
            }, 300);
        });
        $(document).on('click', '.ybt-tm-user-search-item', function() {
            var value = $(this).data('value'), text = $(this).find('span').text();
            var $resultsDiv = $(this).closest('.ybt-tm-user-search-results');
            $resultsDiv.siblings('input[type="hidden"]').val(value);
            $resultsDiv.siblings('.ybt-tm-user-search-input, #bulk-uname').val(text);
            $resultsDiv.removeClass('open').empty();
        });
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.ybt-tm-user-search').length) {
                $('.ybt-tm-user-search-results').removeClass('open');
            }
        });
    });
})(jQuery);

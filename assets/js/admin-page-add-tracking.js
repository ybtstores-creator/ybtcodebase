/**
 * YBT Packer — Add Tracking page logic
 * Extracted from admin-add-tracking.php inline <script> block.
 *
 * Handles: customer auto-lookup, single entry form, bulk entry form, recent additions.
 */
/* global jQuery, ybt_admin */

(function ($) {
    if (typeof ybt_admin === 'undefined') return;

    var ajaxUrl = ybt_admin.ajax_url;
    var nonce = ybt_admin.nonce;

    // --- Customer Auto-fill on Username Input ---
    var customerLookupTimeout = null;
    var usernameInput = $('input[name="username"]').first();
    var customerDataCache = {};

    if (usernameInput.length) {
        usernameInput.on('input change', function () {
            var value = $(this).val();
            if (customerLookupTimeout) clearTimeout(customerLookupTimeout);
            if (value.length < 2) return;

            customerLookupTimeout = setTimeout(function () {
                if (customerDataCache[value]) {
                    autoFillCustomerData(customerDataCache[value]);
                    return;
                }

                usernameInput.after('<span class="customer-lookup-loading ms-2"><i class="fas fa-spinner fa-spin text-muted"></i> Searching...</span>');

                $.post(ajaxUrl, {
                    action: 'ybt_customer_lookup',
                    nonce: nonce,
                    username: value
                }, function (res) {
                    $('.customer-lookup-loading').remove();
                    if (res.success && res.data.users && res.data.users.length > 0) {
                        res.data.users.forEach(function (user) {
                            customerDataCache[user.username] = user;
                        });
                        var exactMatch = res.data.users.find(function (u) {
                            return u.username.toLowerCase() === value.toLowerCase();
                        });
                        if (exactMatch) autoFillCustomerData(exactMatch);
                    }
                }).fail(function () {
                    $('.customer-lookup-loading').remove();
                });
            }, 300);
        });
    }

    function autoFillCustomerData(user) {
        var emailInput = $('input[name="email"]');
        if (emailInput.length && user.email) emailInput.val(user.email);

        var phoneInput = $('input[name="phone"]');
        if (phoneInput.length && user.phone) phoneInput.val(user.phone);

        var customIdInput = $('input[name="custom_user_id"]');
        if (customIdInput.length && user.custom_user_id) customIdInput.val(user.custom_user_id);

        usernameInput.after('<span class="customer-filled ms-2 text-success"><i class="fas fa-check-circle"></i> ' + escapeHtml(user.display_name) + '</span>');
        setTimeout(function () {
            $('.customer-filled').fadeOut(function () { $(this).remove(); });
        }, 3000);
    }

    // --- Recent Additions ---
    function loadRecentAdditions() {
        var $container = $('#recent-additions-container');
        $.post(ajaxUrl, {
            action: 'ybt_get_recent_additions',
            nonce: nonce
        }, function (res) {
            if (res.success) {
                $container.html(res.data);
            } else {
                $container.html('<div class="alert alert-warning">Failed to load logs.</div>');
            }
        }).fail(function (xhr, status, error) {
            $container.html('<div class="alert alert-danger">Connection error: ' + escapeHtml(error) + '</div>');
        });
    }
    loadRecentAdditions();

    $(document).on('click', '#refresh-recent', function () {
        var $btn = $(this);
        $btn.find('i').addClass('fa-spin');
        loadRecentAdditions();
        setTimeout(function () { $btn.find('i').removeClass('fa-spin'); }, 600);
    });

    // --- Single Entry Handler ---
    $(document).on('submit', '#admin-add-single-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var $status = $('#single-add-status');
        var originalText = $btn.html();

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');
        $status.hide();

        var formData = new FormData(this);
        formData.append('action', 'ybt_add_tracking');
        formData.append('nonce', nonce);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $btn.prop('disabled', false).html(originalText);
                if (res.success) {
                    $status.html('<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>' + escapeHtml(res.data || 'Success') + '</div>').fadeIn();
                    // Check if in edit mode (has tracking_id hidden field)
                    if ($form.find('input[name="tracking_id"]').length) {
                        $status.append('<p class="text-sm mt-2">Redirecting to management console...</p>');
                        setTimeout(function () {
                            window.location.href = ybt_admin.manageTrackingUrl || (ajaxUrl.replace('admin-ajax.php', '') + 'admin.php?page=ybt-manage-tracking');
                        }, 1500);
                    } else {
                        $form[0].reset();
                        $('input[name="tracking_number"]').focus();
                        loadRecentAdditions();
                    }
                } else {
                    $status.html('<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>' + escapeHtml(res.data || 'Unknown error') + '</div>').fadeIn();
                }
            },
            error: function (xhr, status, error) {
                $btn.prop('disabled', false).html(originalText);
                $status.html('<div class="alert alert-danger">Connection error: ' + escapeHtml(error) + '</div>').fadeIn();
            }
        });
    });

    // --- Bulk Entry Handler ---
    $(document).on('submit', '#admin-add-bulk-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var $status = $('#bulk-add-status');
        var originalText = $btn.html();

        var trackingText = $('textarea[name="tracking_numbers"]').val().trim();
        if (!trackingText) return;
        var lines = trackingText.split('\n').map(function (l) { return l.trim(); }).filter(function (l) { return l.length > 0; });
        if (lines.length === 0) return;

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing ' + lines.length + ' items...');
        $status.hide();

        $.post(ajaxUrl, {
            action: 'ybt_add_multiple_tracking',
            nonce: nonce,
            tracking_numbers: lines,
            username: $form.find('input[name="username"]').val(),
            shipping_method: $form.find('select[name="shipping_method"]').val()
        }, function (res) {
            $btn.prop('disabled', false).html(originalText);
            if (res.success) {
                var msg = (res.data && res.data.message) || 'Batch processed successfully.';
                $status.html('<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>' + escapeHtml(msg) + '</div>').fadeIn();
                $form[0].reset();
                loadRecentAdditions();
            } else {
                $status.html('<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>' + escapeHtml(res.data || 'Unknown error') + '</div>').fadeIn();
            }
        }).fail(function (xhr, status, error) {
            $btn.prop('disabled', false).html(originalText);
            $status.html('<div class="alert alert-danger">Batch processing failed: ' + escapeHtml(error) + '</div>').fadeIn();
        });
    });

})(jQuery);

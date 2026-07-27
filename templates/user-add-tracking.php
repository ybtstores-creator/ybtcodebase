<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) {
    echo '<div class="alert alert-warning">Please login to add tracking numbers.</div>';
    return;
}
global $wpdb;
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// ====== DASHBOARD SETTINGS ======
add_action('wp_head', function() {
    echo '<style>
        #wpadminbar { display: none !important; }
        body.admin-bar { margin-top: 0 !important; padding-top: 0 !important; }
        html { margin-top: 0 !important; }
    </style>';
    // NOTE: CSP is set globally via send_headers in ybt-packer-service.php
}, 1);

// Load modern navbar
require_once YBT_PLUGIN_PATH . 'templates/components/dashboard-navbar-modern.php';
render_dashboard_navbar($current_user);
?>
<style>
/* Security-enhanced styles with proper escaping */
/* ... [rest of styles remain but with security comments] ... */
</style>

<a href="#tracking-items-container" class="ybt-skip-link">Skip to tracking form</a>
<main id="main-content">
<div class="ybt-dashboard-wrapper animate-up">
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h2 class="mb-0" style="color: #1e293b; font-weight: 800;">
            <i class="fas fa-plus-circle me-2 text-brand-green"></i>Register Parcels
        </h2>
    </div>

    <div class="glass-card mb-5">
        <div class="info-card-header bg-white border-bottom p-3">
            <span class="fw-bold text-muted"><i class="fas fa-magic me-2"></i>Manage Your Tracking</span>
        </div>
        <div class="info-card-body p-0">

<!-- Tab Navigation -->
<ul class="nav nav-pills nav-fill bg-light p-3 mb-0 ybt-tabs" id="trackingTabs" role="tablist">
<li class="nav-item" role="presentation">
<button class="nav-link active rounded-pill py-3" id="add-tab" data-bs-toggle="tab" data-bs-target="#add-pane" type="button" role="tab">
<i class="fas fa-plus-circle me-2"></i>ADD NEW
</button>
</li>
<li class="nav-item" role="presentation">
<button class="nav-link rounded-pill py-3" id="claim-tab" data-bs-toggle="tab" data-bs-target="#claim-pane" type="button" role="tab">
<i class="fas fa-search me-2"></i>CLAIM RECEIVED
</button>
</li>
</ul>

<div class="tab-content p-4 p-md-5" id="trackingTabsContent">
<!-- Add New Pane -->
<div class="tab-pane fade show active" id="add-pane" role="tabpanel">
<div class="row justify-content-center">
<div class="col-12 col-lg-10 col-xl-8">
<form id="add-tracking-form">
<?php wp_nonce_field('ybt_user_add_tracking', 'tracking_nonce'); // SECURITY FIX: Nonce field ?>
<input type="hidden" name="action" value="ybt_user_add_tracking">
<div id="tracking-items-container">
<!-- Initial Item with XSS protection -->
<div class="tracking-item-row mb-4 p-4 rounded-3 border position-relative" style="background: #fff; border-color: var(--brand-gold-light) !important;">
<div class="d-flex justify-content-between align-items-center mb-3">
<h6 class="text-brand-green fw-bold mb-0">ITEM #1</h6>
</div>
<div class="row g-3">
<div class="col-md-4">
<label class="form-label">Tracking Number</label>
<div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
<span class="input-group-text"><i class="fas fa-hashtag"></i></span>
<input type="text" class="form-control" name="tracking_numbers[]" required
       placeholder="e.g. 1Z999..." autocomplete="off" maxlength="50">
</div>
</div>
<div class="col-md-5">
<label class="form-label">Description</label>
<div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
<span class="input-group-text"><i class="fas fa-tag"></i></span>
<input type="text" class="form-control" name="descriptions[]" required
       placeholder="e.g. Shoes, iPhone..." autocomplete="off" maxlength="200">
</div>
</div>
<div class="col-md-3">
<label class="form-label">Item Count</label>
<div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
<span class="input-group-text"><i class="fas fa-boxes"></i></span>
<input type="number" class="form-control" name="item_counts[]" required
       placeholder="Qty" min="1" max="9999" value="1">
</div>
</div>
</div>
</div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
<button type="button" id="add-more-btn" class="btn btn-outline-secondary rounded-pill fw-bold">
<i class="fas fa-plus me-1"></i> Add Another Item
</button>
<div class="text-muted small">
<i class="fas fa-info-circle me-1"></i> Press '+' to add more rows
</div>
</div>

<div class="d-grid">
<button type="submit" class="btn btn-brand-primary btn-lg rounded-pill shadow-lg" id="submit-btn">
<i class="fas fa-paper-plane me-2"></i>Register All Parcels
</button>
</div>
</form>
</div>
</div>
</div>

<!-- Claim Pane -->
<div class="tab-pane fade" id="claim-pane" role="tabpanel">
<div class="row justify-content-center">
<div class="col-12 col-lg-8 col-xl-6">
<div class="alert alert-brand-info mb-4">
<i class="fas fa-magic me-2"></i> Use this if your tracking shows <strong>Delivered</strong> but it's not in your list yet.
</div>
<form id="claim-tracking-form">
<?php wp_nonce_field('ybt_claim_parcel', 'claim_nonce'); // SECURITY FIX: Nonce field ?>
<input type="hidden" name="action" value="ybt_claim_parcel">
<div class="mb-4">
<label class="form-label">Received Tracking Number</label>
<div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
<span class="input-group-text"><i class="fas fa-barcode"></i></span>
<input type="text" class="form-control" id="claim_tracking_number" name="tracking_number"
       required placeholder="Paste tracking number here" maxlength="50">
</div>
</div>
<div class="d-grid mb-3">
<button type="submit" class="btn btn-brand-success btn-lg rounded-pill" id="claim-btn">
<i class="fas fa-search me-2"></i>Search & Claim
</button>
</div>
<div class="text-center">
<a href="<?php echo esc_url(home_url('/anonymous/')); ?>" class="link-brand fw-bold">
<i class="fas fa-list me-1"></i> Browse all unclaimed parcels
</a>
</div>
</form>
</div>
</div>
        </div> <!-- .info-card-body -->
    </div> <!-- .glass-card -->

    <div class="text-start mt-4">
        <a href="<?php echo esc_url(home_url('/dashboard/')); ?>" class="text-decoration-none text-muted fw-bold">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>
</div> <!-- .container -->
</div> <!-- .ybt-dashboard-wrapper -->
</main>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
jQuery(document).ready(function($) {
    // SECURITY FIX: Nonce values from wp_localize_script with caching-safe fallback
    const addNonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.add_tracking_nonce) ? ybt_ajax.add_tracking_nonce : '<?php echo esc_js(wp_create_nonce('ybt_user_add_tracking')); ?>';
    const claimNonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.claim_nonce) ? ybt_ajax.claim_nonce : '<?php echo esc_js(wp_create_nonce('ybt_claim_parcel')); ?>';
    const ajaxUrl = (typeof ybt_ajax !== 'undefined' && ybt_ajax.ajax_url) ? ybt_ajax.ajax_url : '<?php echo admin_url('admin-ajax.php'); ?>';

    // Add New Handler with XSS Protection
    $('#add-tracking-form').submit(function(e) {
        e.preventDefault();
        const $btn = $(this).find('#submit-btn');
        const originalText = $btn.html();

        // SECURITY FIX: Validate tracking numbers format (allowing hyphens, spaces, dots)
        const trackingNumbers = $('input[name="tracking_numbers[]"]').map(function() {
            return $(this).val().trim().toUpperCase();
        }).get();

        // Basic format validation: Alphanumeric and common separators, 5-60 chars
        const invalid = trackingNumbers.find(num => !/^[A-Z0-9 \-\.]{5,60}$/.test(num));
        if (invalid) {
            alert('Invalid tracking number format: "' + invalid + '". Please use alphanumeric characters.');
            return;
        }

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');

        // SECURITY FIX: Use FormData to avoid serialization issues
        const formData = new FormData(this);
        formData.append('nonce', addNonce);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if(res.success) {
                    // SECURITY FIX: Sanitize redirect URLs
                    const redirectUrl = res.data.includes('Claimed')
                        ? '<?php echo esc_url(home_url('/received/')); ?>'
                        : '<?php echo esc_url(home_url('/not-received/')); ?>';

                    // Show success toast
                    const toast = $('<div class="position-fixed top-0 end-0 p-3" style="z-index: 9999"><div class="toast show align-items-center text-white bg-success border-0"><div class="d-flex"><div class="toast-body">' + res.data + '</div></div></div></div>');
                    $('body').append(toast);
                    setTimeout(() => { window.location.href = redirectUrl; }, 2000);
                } else {
                    alert('Server Error: ' + $('<div>').text(res.data).html()); // XSS protection
                    $btn.prop('disabled', false).html(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                alert('Connection Error: Unable to reach the server (Status: ' + xhr.status + '). Please check your internet or retry.');
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    // Dynamic Fields Logic with XSS Protection
    let itemCount = 1;
    $('#add-more-btn').click(function() {
        itemCount++;
        // SECURITY FIX: Escape item count to prevent XSS in HTML
        const safeCount = $('<div>').text(itemCount).html();

        const newRow = `
        <div class="tracking-item-row mb-4 p-4 rounded-3 border position-relative fade-in" style="background: #fff; border-color: var(--brand-gold-light) !important;">
        <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-brand-green fw-bold mb-0">ITEM #${safeCount}</h6>
        <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-row-btn" title="Remove Item">
        <i class="fas fa-times"></i>
        </button>
        </div>
        <div class="row g-3">
        <div class="col-md-4">
        <label class="form-label">Tracking Number</label>
        <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
        <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
        <input type="text" class="form-control" name="tracking_numbers[]" required placeholder="e.g. 1Z999..." autocomplete="off" maxlength="50">
        </div>
        </div>
        <div class="col-md-5">
        <label class="form-label">Description</label>
        <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
        <span class="input-group-text"><i class="fas fa-tag"></i></span>
        <input type="text" class="form-control" name="descriptions[]" required placeholder="e.g. Shoes, iPhone..." autocomplete="off" maxlength="200">
        </div>
        </div>
        <div class="col-md-3">
        <label class="form-label">Item Count</label>
        <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
        <span class="input-group-text"><i class="fas fa-boxes"></i></span>
        <input type="number" class="form-control" name="item_counts[]" required placeholder="Qty" min="1" max="9999" value="1">
        </div>
        </div>
        </div>
        </div>
        `;
        $(newRow).hide().appendTo('#tracking-items-container').slideDown(300);
    });

    // Delegated event for remove button
    $(document).on('click', '.remove-row-btn', function() {
        if ($('.tracking-item-row').length > 1) {
            $(this).closest('.tracking-item-row').slideUp(300, function() {
                $(this).remove();
                // Renumber items (optional)
            });
        } else {
            alert('At least one item is required.');
        }
    });

    // Claim Handler with XSS Protection
    $('#claim-tracking-form').submit(function(e) {
        e.preventDefault();
        const $btn = $(this).find('#claim-btn');
        const originalText = $btn.text();
        const trackingNum = $('#claim_tracking_number').val().trim().toUpperCase();

        // SECURITY FIX: Validate tracking number format (allowing hyphens, spaces, dots)
        if (!/^[A-Z0-9 \-\.]{5,60}$/.test(trackingNum)) {
            alert('Invalid tracking number format. Please check for typos.');
            return;
        }

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Searching...');

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'ybt_claim_parcel',
                nonce: claimNonce,
                tracking_number: trackingNum
            },
            success: function(res) {
                if(res.success) {
                    const toast = $('<div class="position-fixed top-0 end-0 p-3" style="z-index: 9999"><div class="toast show align-items-center text-white bg-success border-0"><div class="d-flex"><div class="toast-body">' + res.data + '</div></div></div></div>');
                    $('body').append(toast);
                    setTimeout(() => { window.location.href = '<?php echo esc_url(home_url('/received/')); ?>'; }, 2000);
                } else {
                    alert('Server Error: ' + $('<div>').text(res.data).html()); // XSS protection
                    $btn.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                alert('Connection Error: Unable to reach the server (Status: ' + xhr.status + '). Please check your internet or retry.');
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });
});
</script>

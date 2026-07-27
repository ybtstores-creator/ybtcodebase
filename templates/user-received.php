<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) { echo '<div class="alert alert-warning">Please login.</div>'; return; }

$current_user = wp_get_current_user();
global $wpdb;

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

// Pagination
$per_page = 25;
$current_page = max(1, get_query_var('paged', 1));
$offset = ($current_page - 1) * $per_page;

// Fetch Data
$items = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE (user_id = %d OR username = %s) AND status = 'received' ORDER BY date_received DESC LIMIT %d OFFSET %d", get_current_user_id(), $current_user->user_login, $per_page, $offset));

$total_items = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking WHERE (user_id = %d OR username = %s) AND status = 'received'", get_current_user_id(), $current_user->user_login));
$total_pages = ceil($total_items / $per_page);
?><div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="mb-0" style="color: #1e293b; font-weight: 800;"><i class="fas fa-warehouse text-success me-2"></i>In Warehouse</h2>
            <div class="badge bg-success bg-opacity-10 text-success rounded-pill px-4 py-2" style="border: 1px solid rgba(0,0,0,0.05);">
                Total Items: <?php echo intval($total_items); ?>
            </div>
        </div>

        <form id="packing-request-form">
            <!-- Floating Selection Badge -->
            <div id="selection-badge" class="position-fixed" style="top: 80px; right: 20px; z-index: 1050; display: none;">
                <div class="bg-primary text-white rounded-pill px-3 py-2 shadow-lg d-flex align-items-center gap-2">
                    <i class="fas fa-check-circle"></i>
                    <span class="fw-bold">0</span>
                    <span class="small">selected</span>
                </div>
            </div>
            
            <div class="glass-card">
                <div class="info-card-header bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold text-muted"><i class="fas fa-check-double me-2"></i>Select items to pack together</span>
                    <button type="button" id="btn-request-packing" class="btn btn-primary rounded-pill shadow-sm px-4">
                        <i class="fas fa-box-open me-2"></i>Request Packing
                    </button>
                </div>
                <div class="info-card-body p-0">
                    <?php if ($items): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="bg-light text-muted small text-uppercase" style="letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="ps-4 py-3" style="width:50px;"><input type="checkbox" id="select-all" class="form-check-input"></th>
                                        <th class="py-3">Tracking Details</th>
                                        <th class="py-3">Contents</th>
                                        <th class="py-3">Images</th>
                                        <th class="text-end pe-4 py-3">Received Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td class="ps-4"><input type="checkbox" name="tracking_ids[]" class="item-checkbox form-check-input" value="<?php echo $item->id; ?>"></td>
                                        <td>
                                            <div class="fw-bold text-dark fs-5"><?php echo esc_html($item->tracking_number); ?></div>
                                            <div class="text-muted small"><?php echo esc_html($item->description); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill">
                                                <i class="fas fa-cubes me-1"></i><?php echo esc_html($item->item_count); ?> items
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($item->images):
                                                $images = explode(',', $item->images);
                                                $images = array_filter(array_map('trim', $images));
                                            ?>
                                                <div class="d-flex gap-2">
                                                    <?php foreach (array_slice($images, 0, 3) as $image):
                                                        $image_url = esc_url($image);
                                                        if (empty($image_url) || !preg_match('/\.(jpe?g|png|gif|webp)$/i', $image_url)) continue;
                                                    ?>
                                                        <div class="position-relative ybt-thumb-wrap" style="width: 45px; height: 45px;">
                                                            <img src="<?php echo $image_url; ?>" class="rounded shadow-sm border ybt-thumb" style="width:100%; height:100%; object-fit:cover; cursor:pointer; transition: transform 0.2s;" data-fullscreen="<?php echo esc_js($image_url); ?>" alt="Parcel image">
                                                        </div>
                                                    <?php endforeach; ?>
                                                    <?php if(count($images) > 3): ?>
                                                        <button type="button" class="btn btn-sm btn-light rounded-circle border d-flex align-items-center justify-content-center view-images" style="width: 45px; height: 45px;" data-images="<?php echo esc_attr(implode(',', array_map('esc_url', $images))); ?>">+<?php echo count($images)-3; ?></button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small opacity-50">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="text-dark fw-medium"><?php echo date('M j, Y', strtotime($item->date_received)); ?></div>
                                            <div class="text-muted small"><?php echo date('h:i A', strtotime($item->date_received)); ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-warehouse fa-4x mb-4 opacity-25"></i>
                            <h4>No items in warehouse</h4>
                            <p>Once your parcels arrive, they will appear here ready for packing.</p>
                            <a href="<?php echo home_url('/add-tracking/'); ?>" class="btn btn-outline-primary rounded-pill mt-2">Add Tracking Number</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-5 d-flex justify-content-center">
            <?php
            echo paginate_links(array(
                'base'      => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
                'format'    => 'page/%#%/',
                'current'   => $current_page,
                'total'     => $total_pages,
                'prev_text' => '<i class="fas fa-chevron-left"></i>',
                'next_text' => '<i class="fas fa-chevron-right"></i>',
                'type'      => 'list',
                'end_size'  => 1,
                'mid_size'  => 1
            ));
            ?>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Image Viewer Modal (Glassmorphism) -->
<div id="image-viewer-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index:9999; align-items:center; justify-content:center;">
    <div class="glass-card" style="padding:20px; max-width:90%; max-height:90%; overflow-y:auto; width:800px; background: rgba(255, 255, 255, 0.95); border: 1px solid rgba(0,0,0,0.1);">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <h5 class="mb-0 text-dark"><i class="fas fa-image me-2 text-primary"></i>Parcel Images</h5>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" data-action="close-modal" data-target="image-viewer-modal"><i class="fas fa-times"></i></button>
        </div>
        <div id="image-gallery" class="text-center d-flex flex-wrap justify-content-center gap-3"></div>
    </div>
</div>

<!-- Fullscreen Zoom Overlay -->
<div id="ybt-fullscreen-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); z-index:99999; align-items:center; justify-content:center; cursor:zoom-out;">
    <img id="ybt-fullscreen-img" src="" style="max-width:90%; max-height:90%; border-radius:8px; box-shadow:0 0 50px rgba(0,0,0,0.5);">
    <a id="ybt-fullscreen-download" href="#" download class="btn btn-light btn-sm rounded-pill position-fixed" style="bottom:20px; right:20px; z-index:100000;">
        <i class="fas fa-download me-1"></i>Download
    </a>
</div>

<!-- Packing Modal (Glassmorphism) -->
<div id="packing-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index:9999; align-items:center; justify-content:center;">
    <div class="glass-card p-4 mx-3" style="width: 100%; max-width: 550px; background: #fff; position: relative;">
        <button type="button" class="btn-close position-absolute" style="top: 15px; right: 15px;" data-action="close-modal" data-target="packing-modal" aria-label="Close"></button>
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                <i class="fas fa-box-open"></i>
            </div>
            <h4 class="fw-bold">Confirm Packing Request</h4>
            <p class="text-muted">You are requesting to pack <span class="badge bg-primary rounded-pill" id="selected-count">0</span> items.</p>
        </div>

        <form id="confirm-packing-form">
            <input type="hidden" name="action" value="ybt_request_packing">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ybt_packing_request'); ?>">
            <input type="hidden" name="tracking_ids" id="modal-tracking-ids">

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-bold small text-uppercase text-muted">Receiver Name / Company</label>
                    <input type="text" name="shipping_company_name" class="form-control form-control-lg bg-light border-0" required placeholder="e.g. John Doe Imports">
                </div>

                 <div class="col-12">
                     <label class="form-label fw-bold small text-uppercase text-muted">Delivery Address</label>
                     <textarea name="shipping_company_address" class="form-control form-control-lg bg-light border-0" required rows="2" placeholder="Full delivery address"></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase text-muted">Phone Number</label>
                    <input type="text" name="shipping_company_phone" class="form-control form-control-lg bg-light border-0" required placeholder="+234...">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold small text-uppercase text-muted">Shipping Mark</label>
                    <input type="text" name="shipping_mark" class="form-control form-control-lg bg-light border-0" required placeholder="e.g. YBT-001">
                </div>

                 <div class="col-12">
                     <label class="form-label fw-bold small text-uppercase text-muted">Special Instructions (Optional)</label>
                     <textarea name="instructions" class="form-control form-control-lg bg-light border-0" rows="2" placeholder="e.g. Fragile, Remove shoe boxes..."></textarea>
                </div>
            </div>

            <div class="d-grid gap-2 mt-4 pt-2">
                <button type="submit" class="btn btn-primary btn-lg shadow-sm">Submit Request</button>
                <button type="button" class="btn btn-light btn-sm text-muted" data-action="close-modal" data-target="packing-modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
// DOM Safety: Check for ybt_ajax object
if (typeof ybt_ajax === 'undefined') {
    window.ybt_ajax = {
        nonce: '<?php echo esc_js(wp_create_nonce("ybt_nonce")); ?>',
        ajax_url: '<?php echo admin_url("admin-ajax.php"); ?>'
    };
}

const escapeHtml = (u) => u ? String(u).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#039;"}[s])) : '';

jQuery(document).ready(function($) {
    // === Cross-Page Selection Logic ===
    const SELECTION_KEY = 'ybt_received_selections';

    function getSelected() {
        const stored = sessionStorage.getItem(SELECTION_KEY);
        return stored ? JSON.parse(stored) : [];
    }

    function saveSelected(ids) {
        sessionStorage.setItem(SELECTION_KEY, JSON.stringify(ids));
        updateFloatingCount(ids.length);
    }

    function updateFloatingCount(count) {
        const badge = $('#selection-badge');
        if (count > 0) {
            badge.find('span.fw-bold').text(count);
            badge.fadeIn();
            $('#btn-request-packing').html('<i class="fas fa-box-open me-2"></i>Request Packing (' + count + ')');
        } else {
            badge.hide();
            $('#btn-request-packing').html('<i class="fas fa-box-open me-2"></i>Request Packing');
        }
    }

    // Initialize selections on load
    function initSelections() {
        const selected = getSelected();
        $('.item-checkbox').each(function() {
            if (selected.includes($(this).val())) {
                $(this).prop('checked', true);
            }
        });
        updateFloatingCount(selected.length);
        
        // Check if select-all should be checked
        if ($('.item-checkbox').length > 0 && $('.item-checkbox:not(:checked)').length === 0) {
            $('#select-all').prop('checked', true);
        }
    }

    initSelections();

    // Individual Checkbox Change
    $('.item-checkbox').change(function() {
        let selected = getSelected();
        const id = $(this).val();

        if ($(this).is(':checked')) {
            if (!selected.includes(id)) selected.push(id);
        } else {
            selected = selected.filter(i => i !== id);
            $('#select-all').prop('checked', false);
        }
        saveSelected(selected);
    });

    // Select All (Current Page)
    $('#select-all').change(function() {
        const isChecked = $(this).prop('checked');
        let selected = getSelected();
        
        $('.item-checkbox').each(function() {
            const id = $(this).val();
            $(this).prop('checked', isChecked);
            
            if (isChecked) {
                if (!selected.includes(id)) selected.push(id);
            } else {
                selected = selected.filter(i => i !== id);
            }
        });
        saveSelected(selected);
    });

    $('#btn-request-packing').click(function() {
        const ids = getSelected();
        if(ids.length === 0) {
            alert('Please select at least one item to pack. You can select items across multiple pages!');
            return;
        }

        $('#selected-count').text(ids.length);
        $('#modal-tracking-ids').val(ids.join(','));
        $('#packing-modal').css('display', 'flex').hide().fadeIn(200);
    });

    $('#confirm-packing-form').submit(function(e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]');
        var originalText = btn.text();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');

        $.post(ybt_ajax.ajax_url, $(this).serialize(), function(res) {
            if(res.success) {
                sessionStorage.removeItem(SELECTION_KEY); // Clear selections on success
                alert(escapeHtml(res.data));
                location.reload();
            } else {
                alert('Error: ' + escapeHtml(res.data));
                btn.prop('disabled', false).text(originalText);
            }
        }).fail(function() {
            alert('A network error occurred. Please try again.');
            btn.prop('disabled', false).text(originalText);
        });
    });

    // View Images - Shared gallery renderer with download support
    window.openImageFullscreen = function(src) {
        if (!src) return;
        const images = String(src).split(',').map(img => img.trim()).filter(img => img && img.match(/\.(jpe?g|png|gif|webp)$/i));
        if (!images.length) { alert('No valid images found.'); return; }

        let html = '';
        images.forEach((img, index) => {
            const safeImg = escapeHtml(img);
            html += `
                <div class="p-2 border rounded bg-white" style="max-width:100%;">
                    <img src="${safeImg}" class="rounded shadow-sm ybt-gallery-img" style="max-width:100%; max-height:400px; object-fit:contain; display:block; cursor:zoom-in;" data-fullscreen="${safeImg}" alt="Parcel image ${index + 1}">
                    <div class="mt-2 d-flex gap-2 justify-content-center">
                        <a href="${safeImg}" download class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-download me-1"></i>Download
                        </a>
                        <button class="btn btn-sm btn-outline-secondary copy-url" data-url="${safeImg}">
                            <i class="fas fa-copy me-1"></i>Copy URL
                        </button>
                    </div>
                </div>
            `;
        });
        $('#image-gallery').html(html);
        $('#image-viewer-modal').css('display', 'flex').hide().fadeIn(200);
    };

    // View All images button
    $('.view-images').click(function(e) {
        e.stopPropagation();
        const rawImages = $(this).data('images');
        if (rawImages) openImageFullscreen(rawImages);
    });

    // Thumbnail click -> open fullscreen zoom overlay
    $(document).on('click', '.ybt-thumb, .ybt-gallery-img', function(e) {
        e.stopPropagation();
        const src = $(this).data('fullscreen');
        if (!src) return;
        $('#ybt-fullscreen-img').attr('src', src);
        $('#ybt-fullscreen-download').attr('href', src).attr('download', src.split('/').pop() || 'image');
        $('#ybt-fullscreen-overlay').css('display', 'flex').hide().fadeIn(200);
    });

    // Close fullscreen overlay
    $('#ybt-fullscreen-overlay').click(function(e) {
        if (e.target === this || e.target.id === 'ybt-fullscreen-img') {
            $(this).fadeOut(200);
        }
    });

    // Copy URL functionality
    $(document).on('click', '.copy-url', function() {
        const url = $(this).data('url');
        if (!url) return;
        navigator.clipboard.writeText(url).then(() => {
            const original = $(this).html();
            $(this).html('<i class="fas fa-check text-success me-1"></i>Copied!').prop('disabled', true);
            setTimeout(() => $(this).html(original).prop('disabled', false), 2000);
        }).catch(() => {
            const $temp = $('<input>');
            $('body').append($temp);
            $temp.val(url).select();
            try { document.execCommand('copy'); } catch(e) {}
            $temp.remove();
        });
    });

    // Close modal on outside click
    $('#image-viewer-modal').click(function(e) {
        if (e.target === this) $(this).fadeOut(200);
    });

    // Close packing modal on outside click
    $('#packing-modal').click(function(e) {
        if (e.target === this) $(this).hide();
    });

    // Close packing modal on Escape key
    $(document).keydown(function(e) {
        if (e.key === 'Escape') {
            $('#packing-modal').hide();
            $('#image-viewer-modal').fadeOut(200);
        }
    });
});
</script>

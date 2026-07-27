<?php
/**
 * User Packed Items Page
 * Displays all packed items for the logged-in user
 * SECURITY FIXES: XSS prevention, SQL injection protection, capability checks
 */
if (!defined('ABSPATH')) exit;

// NOTE: Authentication redirect is handled by YBT_Core::handle_authentication_redirects()
// via 'template_redirect' hook at priority 5. Do NOT add wp_redirect() here.

global $wpdb;
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// ====== DASHBOARD SETTINGS ======
add_action('wp_head', function() {
    echo '<style>
        #wpadminbar { display: none !important; }
        body.admin-bar { margin-top: 0 !important; padding-top: 0 !important; }
        html { margin-top: 0 !important; }
        .admin-notes-bubble {
            background: #fff8e1;
            border-left: 3px solid #ffc107;
            border-radius: 6px;
            padding: 6px 10px;
            max-width: 250px;
            font-size: 0.85rem;
            color: #5d4037;
            line-height: 1.4;
        }
        .admin-notes-bubble i {
            float: left;
            margin-top: 2px;
        }
        .admin-notes-bubble span {
            display: block;
            overflow-wrap: break-word;
            word-break: break-word;
        }
    </style>';
    // NOTE: CSP is set globally via send_headers in ybt-packer-service.php
}, 1);

// Enqueue Enhanced CSS with version control

// Load modern navbar
require_once YBT_PLUGIN_PATH . 'templates/components/dashboard-navbar-modern.php';
render_dashboard_navbar($current_user);

// Pagination with security validation
$per_page = 25;
$current_page = max(1, get_query_var('paged') ? intval(get_query_var('paged')) : 1);
$offset = ($current_page - 1) * $per_page;

// SECURITY FIX: Properly prepared query with user validation
$items = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'packed'
    ORDER BY date_packed DESC
    LIMIT %d OFFSET %d",
    $user_id,
    $current_user->user_login,
    $per_page,
    $offset
));

$total_items = intval($wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'packed'",
    $user_id,
    $current_user->user_login
)));
$total_pages = ceil($total_items / $per_page);
?>
<div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="mb-0" style="color: #1e293b; font-weight: 800;">
                <i class="fas fa-box text-primary me-2"></i>Packed & Ready
            </h2>
            <div class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-4 py-2" style="border: 1px solid rgba(0,0,0,0.05);">
                Total Packed: <?php echo esc_html(number_format($total_items)); ?>
            </div>
        </div>

        <div class="glass-card">
            <div class="info-card-header bg-white border-bottom">
                <span class="fw-bold text-muted">Ready for Shipment</span>
            </div>
            <div class="info-card-body p-0">
                <?php if ($items): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light text-muted small text-uppercase" style="letter-spacing: 0.5px;">
                            <tr>
                                <th class="ps-4 py-3">Tracking Details</th>
                                <th class="py-3">Carton Info</th>
                                <th class="py-3">Images</th>
                                <th class="py-3">Admin Notes</th>
                                <th class="text-end pe-4 py-3">Packed Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark fs-5">
                                        <?php echo esc_html($item->tracking_number); ?>
                                    </div>
                                    <div class="text-muted small">
                                        <?php echo esc_html($item->description ?: 'No description'); ?>
                                    </div>
                                    <div class="mt-2">
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill">
                                            <i class="fas fa-cubes me-1"></i><?php echo esc_html($item->item_count ?: 1); ?> items
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($item->carton_length) && !empty($item->carton_width) && !empty($item->carton_height)): ?>
                                    <div class="fw-bold text-dark">
                                        <?php
                                        echo esc_html($item->carton_length . 'x' . $item->carton_width . 'x' . $item->carton_height . ' cm');
                                        ?>
                                    </div>
                                    <div class="text-muted small">
                                        <?php echo esc_html($item->carton_weight ? $item->carton_weight . ' kg' : '-'); ?>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small opacity-50">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($item->images)):
                                        $images = explode(',', $item->images);
                                        $images = array_filter(array_map('trim', $images));
                                        $image_count = count($images);
                                    ?>
                                    <div class="d-flex gap-2">
                                        <?php foreach (array_slice($images, 0, 3) as $image):
                                            // SECURITY FIX: Validate image URL before display
                                            $image_url = esc_url($image);
                                            if (empty($image_url) || !preg_match('/\.(jpe?g|png|gif|webp)$/i', $image_url)) continue;
                                        ?>
                                        <div class="position-relative" style="width: 45px; height: 45px;">
                                            <img src="<?php echo $image_url; ?>"
                                                 class="rounded shadow-sm border ybt-thumb"
                                                 style="width:100%; height:100%; object-fit:cover; cursor:zoom-in;"
                                                 data-fullscreen="<?php echo esc_js($image_url); ?>"
                                                 alt="Parcel image">
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if($image_count > 3): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-light rounded-circle border d-flex align-items-center justify-content-center view-images"
                                                style="width: 45px; height: 45px;"
                                                data-images="<?php echo esc_attr(implode(',', array_map('esc_url', $images))); ?>">
                                            +<?php echo esc_html($image_count - 3); ?>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small opacity-50">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <?php if (!empty($item->admin_notes)): ?>
                                    <div class="admin-notes-bubble" title="Admin Note">
                                        <i class="fas fa-sticky-note text-warning me-1"></i>
                                        <span class="small"><?php echo esc_html($item->admin_notes); ?></span>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small opacity-50">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="text-dark fw-medium">
                                        <?php
                                        echo ($item->date_packed)
                                            ? esc_html(date('M j, Y', strtotime($item->date_packed)))
                                            : '-';
                                        ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-5 text-center text-muted">
                    <i class="fas fa-box-open fa-4x mb-4 opacity-25"></i>
                    <h4>No packed items yet</h4>
                    <p>Items you request for packing will appear here once processed.</p>
                    <a href="<?php echo esc_url(home_url('/received/')); ?>" class="btn btn-outline-primary rounded-pill mt-2">
                        Go to Received Items
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pagination with Security -->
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

<!-- Image Viewer Modal -->
<div id="image-viewer-modal" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light text-dark border-bottom">
                <h5 class="modal-title"><i class="fas fa-image me-2 text-primary"></i>Parcel Images</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4" id="image-gallery-container">
                <!-- Images will be injected here -->
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
jQuery(document).ready(function($) {
    // SECURITY FIX: XSS-safe image viewer
    window.openImageFullscreen = function(src) {
        // Validate URL format before displaying
        if (!src || !src.match(/\.(jpeg|jpg|gif|png|webp)$/i)) {
            alert('Invalid image URL');
            return;
        }

        // Create gallery HTML with XSS protection
        const images = src.split(',').map(img => img.trim()).filter(img => img);
        let galleryHTML = '';

        images.forEach((img, index) => {
            // Double-escape for JavaScript context
            const safeImg = $('<div>').text(img).html();
            galleryHTML += `
                <div class="mb-3 p-2 border rounded bg-white">
                    <img src="${safeImg}" class="img-fluid rounded shadow-sm ybt-gallery-img" style="max-height: 500px; object-fit: contain; cursor:zoom-in;" data-fullscreen="${safeImg}" alt="Parcel image ${index + 1}">
                    <div class="mt-2">
                        <a href="${safeImg}" target="_blank" class="btn btn-sm btn-outline-primary me-2">
                            <i class="fas fa-download me-1"></i>Download
                        </a>
                        <button class="btn btn-sm btn-outline-secondary copy-url" data-url="${safeImg}">
                            <i class="fas fa-copy me-1"></i>Copy URL
                        </button>
                    </div>
                </div>
            `;
        });

        $('#image-gallery-container').html(galleryHTML);
        const modal = new bootstrap.Modal(document.getElementById('image-viewer-modal'));
        modal.show();
    };

    // Copy URL functionality - Use event delegation for dynamically created buttons
    $(document).on('click', '.copy-url', function() {
        const url = $(this).data('url');
        if (!url) return;

        navigator.clipboard.writeText(url).then(() => {
            const original = $(this).html();
            $(this).html('<i class="fas fa-check text-success me-1"></i>Copied!').prop('disabled', true);
            setTimeout(() => $(this).html(original).prop('disabled', false), 2000);
        }).catch(err => {
            console.error('Copy failed:', err);
            // Fallback for older browsers
            const $temp = $('<input>');
            $('body').append($temp);
            $temp.val(url).select();
            try {
                document.execCommand('copy');
                const original = $(this).html();
                $(this).html('<i class="fas fa-check text-success me-1"></i>Copied!').prop('disabled', true);
                setTimeout(() => $(this).html(original).prop('disabled', false), 2000);
            } catch(e) {
                alert('Copy failed. Please copy manually: ' + url);
            }
            $temp.remove();
        });
    });

    // View multiple images button handler
    $('.view-images').click(function() {
        const images = $(this).data('images');
        if (images) {
            openImageFullscreen(images);
        }
    });

    // Thumbnail / gallery image click -> open fullscreen zoom overlay
    $(document).on('click', '.ybt-thumb, .ybt-gallery-img', function(e) {
        e.stopPropagation();
        const src = $(this).data('fullscreen');
        if (!src) return;
        $('#ybt-fullscreen-img').attr('src', src);
        $('#ybt-fullscreen-download').attr('href', src).attr('download', src.split('/').pop() || 'image');
        $('#ybt-fullscreen-overlay').css('display', 'flex').hide().fadeIn(200);
    });

    // Close fullscreen zoom overlay
    $('#ybt-fullscreen-overlay').click(function(e) {
        if (e.target === this || e.target.id === 'ybt-fullscreen-img') {
            $(this).fadeOut(200);
        }
    });

    // Toast notification helper
    function showToast(message, type = 'success') {
        const toast = $(`<div class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>`);
        $('body').append(toast);
        const bsToast = new bootstrap.Toast(toast[0], { delay: 3000 });
        bsToast.show();
        setTimeout(() => toast.remove(), 3500);
    }
});
</script>

<!-- Fullscreen Zoom Overlay -->
<div id="ybt-fullscreen-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); z-index:99999; align-items:center; justify-content:center; cursor:zoom-out;">
    <img id="ybt-fullscreen-img" src="" style="max-width:90%; max-height:90%; border-radius:8px; box-shadow:0 0 50px rgba(0,0,0,0.5);">
    <a id="ybt-fullscreen-download" href="#" download class="btn btn-light btn-sm rounded-pill" style="position:fixed; bottom:20px; right:20px; z-index:100000;">
        <i class="fas fa-download me-1"></i>Download
    </a>
</div>

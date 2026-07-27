<?php
/**
 * User Completed Items Page
 * Displays all completed/shipped items for the logged-in user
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
    </style>';
    // NOTE: CSP is set globally via send_headers in ybt-packer-service.php
}, 1);

// Load modern navbar
require_once YBT_PLUGIN_PATH . 'templates/components/dashboard-navbar-modern.php';
render_dashboard_navbar($current_user);

// Pagination with security validation
$per_page = 25;
$current_page = max(1, intval(isset($_GET['paged']) ? $_GET['paged'] : 1));
$offset = ($current_page - 1) * $per_page;

// SECURITY FIX: Properly prepared query with user validation
$items = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'completed'
    ORDER BY date_completed DESC
    LIMIT %d OFFSET %d",
    $user_id,
    $current_user->user_login,
    $per_page,
    $offset
));

$total_items = intval($wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'completed'",
    $user_id,
    $current_user->user_login
)));
$total_pages = ceil($total_items / $per_page);
?>
<div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="mb-0" style="color: #1e293b; font-weight: 800;">
                <i class="fas fa-check-double text-purple me-2" style="color:#a855f7;"></i>Shipping Completed
            </h2>
            <div class="badge bg-purple bg-opacity-10 text-purple rounded-pill px-4 py-2" style="color:#a855f7; border: 1px solid rgba(168, 85, 247, 0.1);">
                Total SENT: <?php echo esc_html(number_format($total_items)); ?>
            </div>
        </div>

        <div class="glass-card">
            <div class="info-card-header bg-white border-bottom">
                <span class="fw-bold text-muted">Shipped & Completed</span>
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
                                <th class="text-end pe-4 py-3">Shipped Date</th>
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
                                                 class="rounded shadow-sm border"
                                                 style="width:100%; height:100%; object-fit:cover; cursor:pointer;"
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
                                <td class="text-end pe-4">
                                    <div class="text-dark fw-medium">
                                        <?php
                                        echo ($item->date_completed)
                                            ? esc_html(date('M j, Y', strtotime($item->date_completed)))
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
                    <i class="fas fa-plane-departure fa-4x mb-4 opacity-25"></i>
                    <h4>No sent items yet</h4>
                    <p>Items passed to shipping partners will appear here.</p>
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
                <h5 class="modal-title"><i class="fas fa-image me-2 text-success"></i>Parcel Images</h5>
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
                    <img src="${safeImg}" class="img-fluid rounded shadow-sm" style="max-height: 500px; object-fit: contain;" alt="Parcel image ${index + 1}">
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

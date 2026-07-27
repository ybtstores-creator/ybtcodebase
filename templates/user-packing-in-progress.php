<?php
if (!defined('ABSPATH')) exit;

// NOTE: Authentication redirect is handled by YBT_Core::handle_authentication_redirects()
// via 'template_redirect' hook at priority 5. Do NOT add wp_redirect() here.

$current_user = wp_get_current_user();
$user_id = $current_user->ID;
global $wpdb;

// SECURITY FIX: Properly prepared query with user validation
$items = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s)
    AND status = 'packing_in_progress'
    ORDER BY date_packing_requested DESC",
    $user_id,
    $current_user->user_login
));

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
?><div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="mb-0" style="color: #1e293b; font-weight: 800;">
                <i class="fas fa-box-open text-primary me-2"></i>Consolidating Items
            </h2>
            <div class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-4 py-2" style="border: 1px solid rgba(0,0,0,0.05);">
                Items in Progress: <?php echo count($items); ?>
            </div>
        </div>

        <div class="glass-card mb-4">
            <div class="info-card-header bg-white border-bottom p-3">
                <span class="fw-bold text-muted"><i class="fas fa-list-check me-2"></i>Active Packing Sessions</span>
            </div>
            <div class="info-card-body p-0">
                        <?php if ($items): ?>
                        <div class="table-responsive">
                            <table class="table table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Tracking Number</th>
                                        <th>Description</th>
                                        <th>Items</th>
                                        <th>Images</th>
                                        <th>Date Requested</th>
                                        <th>Batch ID</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($item->tracking_number); ?></strong></td>
                                        <td><?php echo esc_html($item->description ?: 'No description'); ?></td>
                                        <td><?php echo esc_html($item->item_count); ?></td>
                                        <td>
                                            <?php if ($item->images):
                                                $images = explode(',', $item->images);
                                                $images = array_filter(array_map('trim', $images));
                                            ?>
                                            <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:5px;">
                                                <?php foreach (array_slice($images, 0, 3) as $image):
                                                    // SECURITY FIX: Validate image URL before display
                                                    $image_url = esc_url($image);
                                                    if (empty($image_url) || !preg_match('/\.(jpe?g|png|gif|webp)$/i', $image_url)) continue;
                                                ?>
                                                <img src="<?php echo $image_url; ?>" class="ybt-thumb"
                                                     style="width:40px;height:40px;object-fit:cover;border-radius:4px;cursor:zoom-in;border:1px solid #ddd;"
                                                     data-fullscreen="<?php echo esc_js($image_url); ?>"
                                                     alt="Parcel image">
                                                <?php endforeach; ?>
                                            </div>
                                            <button class="btn btn-sm btn-link text-decoration-none view-images"
                                                    data-images="<?php echo esc_attr(implode(',', array_map('esc_url', $images))); ?>">
                                                📷 View All
                                            </button>
                                            <?php else: ?>
                                            <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $date = $item->date_packing_requested ?: $item->date_added;
                                            echo esc_html(date('M j, Y', strtotime($date)));
                                            ?>
                                        </td>
                                        <td>
                                            <?php if($item->batch_id): ?>
                                            <span class="badge bg-info"><?php echo esc_html($item->batch_id); ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-spinner fa-spin me-1"></i> Processing
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-box-open fa-3x mb-3 text-secondary opacity-50"></i><br>
                            You have no items currently being packed.<br>
                            <a href="<?php echo esc_url(home_url('/received/')); ?>" class="btn btn-sm btn-primary mt-3">
                                View Received Items to Pack
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Information Box -->
                <div class="alert alert-info mt-4">
                    <h5 class="alert-heading"><i class="fas fa-info-circle"></i> What happens next?</h5>
                    <p class="mb-0">Our team is currently consolidating your items into cartons. Once completed, they will move to the <strong>Packed</strong> page where you can view the final weight and packing cost.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Viewer Modal -->
<div id="image-viewer-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:20px; border-radius:8px; max-width:90%; max-height:90%; overflow-y:auto; width:600px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Parcel Images</h5>
            <button type="button" class="btn-close" data-action="close-modal" data-target="image-viewer-modal" aria-label="Close"></button>
        </div>
        <div id="image-gallery" class="text-center"></div>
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
                        <a href="${safeImg}" target="_blank" class="btn btn-sm btn-outline-primary me-2" rel="noopener noreferrer">
                            <i class="fas fa-download me-1"></i>Download
                        </a>
                        <button class="btn btn-sm btn-outline-secondary copy-url" data-url="${safeImg}">
                            <i class="fas fa-copy me-1"></i>Copy URL
                        </button>
                    </div>
                </div>
            `;
        });

        $('#image-gallery').html(galleryHTML);
        $('#image-viewer-modal').css('display', 'flex').fadeIn(200);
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

    // Close modal on outside click
    $('#image-viewer-modal').click(function(e) {
        if (e.target === this) $(this).hide();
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
});
</script>

<!-- Fullscreen Zoom Overlay -->
<div id="ybt-fullscreen-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); z-index:99999; align-items:center; justify-content:center; cursor:zoom-out;">
    <img id="ybt-fullscreen-img" src="" style="max-width:90%; max-height:90%; border-radius:8px; box-shadow:0 0 50px rgba(0,0,0,0.5);">
    <a id="ybt-fullscreen-download" href="#" download class="btn btn-light btn-sm rounded-pill" style="position:fixed; bottom:20px; right:20px; z-index:100000;">
        <i class="fas fa-download me-1"></i>Download
    </a>
</div>

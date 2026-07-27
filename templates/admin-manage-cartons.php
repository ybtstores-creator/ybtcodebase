<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

global $wpdb;

// Pagination Setup
$per_page = isset($_GET['per_page']) ? max(10, intval($_GET['per_page'])) : 20;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;

// Search Logic
$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
$search_query = "";
$params = [];

if ($search) {
    $search_query = "AND (t.batch_id LIKE %s OR t.username LIKE %s)";
    $search_term = '%' . $wpdb->esc_like($search) . '%';
    $params[] = $search_term;
    $params[] = $search_term;
}

// Increase GROUP_CONCAT limit to handle many tracking numbers
$wpdb->query("SET SESSION group_concat_max_len = 10000");

// Main Query setup
$query = "
    SELECT
        t.batch_id,
        MAX(t.username) as username,
        MAX(t.user_id) as user_id,
        COUNT(t.id) as item_count,
        MAX(t.cartons) as carton_count,
        MAX(t.weight_kg) as total_weight,
        MAX(t.payment_amount) as payment_amount,
        MAX(t.payment_currency) as payment_currency,
        MAX(t.status) as status,
        MAX(COALESCE(t.date_packed, t.date_packing_requested, t.date_added)) as date_created,
        (SELECT payment_evidence FROM {$wpdb->prefix}ybt_tracking WHERE batch_id = t.batch_id AND payment_evidence IS NOT NULL AND payment_evidence != '' LIMIT 1) as payment_evidence,
        GROUP_CONCAT(DISTINCT t.tracking_number ORDER BY t.tracking_number SEPARATOR ', ') as tracking_numbers
    FROM {$wpdb->prefix}ybt_tracking t
    WHERE t.batch_id IS NOT NULL AND t.batch_id != ''
    $search_query
    GROUP BY t.batch_id
    ORDER BY date_created DESC
    LIMIT %d OFFSET %d
";

$final_params = array_merge($params, [(int)$per_page, (int)$offset]);
$cartons = $wpdb->get_results($wpdb->prepare($query, ...$final_params));

// Total count for pagination - use same logic as main query
$count_query = "SELECT COUNT(DISTINCT t.batch_id) FROM {$wpdb->prefix}ybt_tracking t WHERE t.batch_id IS NOT NULL AND t.batch_id != '' $search_query";
if ($search) {
    $total_items = (int) $wpdb->get_var($wpdb->prepare($count_query, ...$params));
} else {
    $total_items = (int) $wpdb->get_var($count_query);
}
$total_pages = ceil($total_items / $per_page);
?>

<div class="wrap ybt-admin-wrapper">
    <style>
        .ybt-admin-wrapper {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 0;
            margin: -20px 0 0 -20px;
        }
        .ybt-hero-header {
            background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%);
            border-radius: 0 0 24px 24px;
            padding: 32px 40px 28px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 18px;
            box-shadow: 0 4px 24px rgba(11, 122, 112, 0.25);
            position: relative;
            overflow: hidden;
        }
        .ybt-hero-header::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 50%, rgba(255,255,255,0.12) 0%, transparent 60%);
            pointer-events: none;
        }
        .ybt-hero-header::after {
            content: '';
            position: absolute;
            bottom: -40px;
            right: -40px;
            width: 160px;
            height: 160px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
            pointer-events: none;
        }
        .ybt-hero-icon {
            width: 56px;
            height: 56px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #fff;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
        }
        .ybt-hero-text {
            position: relative;
            z-index: 1;
        }
        .ybt-hero-text h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.3px;
            text-shadow: 0 1px 3px rgba(0,0,0,0.10);
        }
        .ybt-hero-text p {
            margin: 4px 0 0;
            font-size: 13px;
            color: rgba(255,255,255,0.80);
            font-weight: 400;
        }

        .ybt-glass-card {
            background: rgba(255, 255, 255, 0.65) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06), inset 0 1px 0 rgba(255,255,255,0.6) !important;
            transition: box-shadow 0.25s ease, transform 0.25s ease;
        }
        .ybt-glass-card:hover {
            box-shadow: 0 8px 32px rgba(11, 122, 112, 0.12), inset 0 1px 0 rgba(255,255,255,0.7) !important;
        }
        .ybt-glass-card .card-header {
            background: rgba(11, 122, 112, 0.06) !important;
            border-bottom: 1px solid rgba(11, 122, 112, 0.10) !important;
            border-radius: 16px 16px 0 0 !important;
        }

        .ybt-admin-wrapper .bg-white,
        .ybt-admin-wrapper .border {
            background: rgba(255, 255, 255, 0.65) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06), inset 0 1px 0 rgba(255,255,255,0.6) !important;
        }

        .ybt-admin-wrapper .button-primary {
            background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-primary-light) 100%) !important;
            border: 1px solid var(--ybt-primary) !important;
            color: #fff !important;
            box-shadow: 0 2px 8px rgba(11, 122, 112, 0.25) !important;
            border-radius: 8px !important;
            font-weight: 600;
        }
        .ybt-admin-wrapper .button-primary:hover {
            background: linear-gradient(135deg, var(--ybt-primary-light) 0%, var(--ybt-primary) 100%) !important;
            box-shadow: 0 4px 16px rgba(11, 122, 112, 0.35) !important;
            transform: translateY(-1px);
        }
        .ybt-admin-wrapper .button-white {
            background: rgba(255, 255, 255, 0.7) !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: var(--ybt-text-dark) !important;
            border-radius: 8px !important;
            backdrop-filter: blur(8px);
        }
        .ybt-admin-wrapper .button-white:hover {
            background: rgba(255, 255, 255, 0.9) !important;
            border-color: var(--ybt-primary) !important;
            color: var(--ybt-primary) !important;
        }

        .ybt-admin-wrapper .table thead {
            background: rgba(11, 122, 112, 0.04) !important;
        }
        .ybt-admin-wrapper .table-hover tbody tr:hover {
            background: rgba(11, 122, 112, 0.04) !important;
        }
        .ybt-admin-wrapper .badge {
            border-radius: 8px !important;
            font-weight: 600;
            font-size: 11px;
            letter-spacing: 0.2px;
        }
        .ybt-admin-wrapper .badge.bg-success-subtle {
            background: rgba(11, 122, 112, 0.10) !important;
            color: var(--ybt-primary) !important;
        }
        .ybt-admin-wrapper .text-primary,
        .ybt-admin-wrapper a.text-primary {
            color: var(--ybt-primary) !important;
        }
        .ybt-admin-wrapper .input-group-text {
            background: rgba(11, 122, 112, 0.06) !important;
            border: 1px solid rgba(11, 122, 112, 0.12) !important;
        }

        .ybt-admin-wrapper .confirm-carton-payment {
            background: linear-gradient(135deg, var(--ybt-gold) 0%, var(--ybt-gold-light) 100%) !important;
            color: #fff !important;
            border: none !important;
            font-size: 10px !important;
            border-radius: 6px !important;
            font-weight: 600;
        }
        .ybt-admin-wrapper .confirm-carton-payment:hover {
            background: linear-gradient(135deg, var(--ybt-gold-light) 0%, var(--ybt-gold) 100%) !important;
            transform: translateY(-1px);
        }

        .ybt-admin-wrapper .modal-content {
            background: rgba(255, 255, 255, 0.85) !important;
            backdrop-filter: blur(20px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            border-radius: 16px !important;
            box-shadow: 0 12px 48px rgba(0, 0, 0, 0.12) !important;
        }
        .ybt-admin-wrapper .modal-header {
            background: rgba(11, 122, 112, 0.04) !important;
            border-bottom: 1px solid rgba(11, 122, 112, 0.10) !important;
        }
        .ybt-admin-wrapper .modal-body {
            background: rgba(255, 255, 255, 0.5) !important;
        }
        .ybt-admin-wrapper .modal-footer {
            background: rgba(255, 255, 255, 0.5) !important;
            border-top: 1px solid rgba(11, 122, 112, 0.10) !important;
        }

        .ybt-admin-wrapper .pagination-wrapper .button {
            background: rgba(255, 255, 255, 0.7) !important;
            border: 1px solid rgba(11, 122, 112, 0.12) !important;
            backdrop-filter: blur(8px);
            border-radius: 8px !important;
        }

        .ybt-admin-wrapper .bg-light {
            background: rgba(255, 255, 255, 0.45) !important;
        }
        .ybt-admin-wrapper .text-dark {
            color: var(--ybt-text-dark) !important;
        }
        .ybt-admin-wrapper .text-muted {
            color: var(--ybt-text-muted) !important;
        }
        .ybt-admin-wrapper .text-secondary {
            color: var(--ybt-text-muted) !important;
        }

        @media (max-width: 768px) {
            .ybt-hero-header {
                padding: 24px 20px 20px;
                flex-direction: column;
                text-align: center;
                border-radius: 0 0 16px 16px;
            }
            .ybt-hero-text h1 { font-size: 20px; }
        }
    </style>

    <div class="ybt-hero-header">
        <div class="ybt-hero-icon">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="ybt-hero-text">
            <h1>Manage Cartons</h1>
            <p>Track, verify, and manage batch shipments</p>
        </div>
    </div>

    <!-- SEARCH / FILTER CARD -->
    <div class="ybt-glass-card p-4 mb-4">
        <h2 class="h5 mb-3" style="color: var(--ybt-text-muted);"><i class="fas fa-search me-2"></i>Search Batches</h2>
        <form method="get" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="ybt-manage-cartons" />

            <div class="col-md-9">
                <label class="form-label fw-bold small mb-1" style="color: var(--ybt-text-dark);">Batch ID or Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search" style="color: var(--ybt-text-muted);"></i></span>
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Enter Batch ID or Username..." class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="button button-primary w-100" style="height: 38px;"><i class="fas fa-filter me-1"></i> Filter Results</button>
            </div>
        </form>
    </div>

    <!-- BATCHES TABLE CARD -->
    <div class="ybt-glass-card" style="overflow: hidden;">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3 py-3">Date Info</th>
                        <th class="py-3">Batch ID</th>
                        <th class="py-3">User</th>
                        <th class="py-3">Items</th>
                        <th class="py-3">Carton Details</th>
                        <th class="py-3">Payment</th>
                        <th class="py-3">Evidence</th>
                        <th class="py-3">Status</th>
                        <th class="py-3">Weight Img</th>
                        <th class="pe-3 py-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($cartons): ?>
                        <?php foreach ($cartons as $carton): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold" style="color: var(--ybt-text-dark);"><?php echo $carton->date_created ? date('M j, Y', strtotime($carton->date_created)) : 'N/A'; ?></div>
                                    <small style="color: var(--ybt-text-muted);"><?php echo $carton->date_created ? date('g:i a', strtotime($carton->date_created)) : ''; ?></small>
                                </td>
                                <td>
                                    <span class="badge" style="background: rgba(255,255,255,0.6); color: var(--ybt-text-dark); border: 1px solid rgba(0,0,0,0.06);"><?php echo esc_html($carton->batch_id); ?></span>
                                </td>
                                <td>
                                    <a href="<?php echo admin_url('user-edit.php?user_id=' . $carton->user_id); ?>" class="text-decoration-none fw-bold" style="color: var(--ybt-primary);">
                                        <i class="fas fa-user-circle me-1"></i><?php echo esc_html($carton->username); ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="button button-white button-small dropdown-toggle w-100 text-start" type="button" data-bs-toggle="collapse" data-bs-target="#items-<?php echo $carton->batch_id; ?>">
                                            <?php echo $carton->item_count; ?> Items <i class="fas fa-chevron-down float-end mt-1"></i>
                                        </button>
                                        <div class="collapse mt-1 p-2 border rounded small" style="max-height: 150px; overflow-y: auto; background: rgba(255,255,255,0.5); border-color: rgba(0,0,0,0.06) !important;" id="items-<?php echo $carton->batch_id; ?>">
                                            <?php
                                            if (!empty($carton->tracking_numbers)) {
                                                $numbers = explode(', ', $carton->tracking_numbers);
                                                foreach ($numbers as $num) echo '<div><i class="fas fa-barcode me-1" style="color: var(--ybt-text-muted);"></i>' . esc_html($num) . '</div>';
                                            } else {
                                                echo '<em style="color: var(--ybt-text-muted);">No items</em>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <div class="mb-1"><i class="fas fa-box me-1" style="color: var(--ybt-text-muted);"></i> <strong>Count:</strong> <?php echo $carton->carton_count ?: '-'; ?></div>
                                        <div><i class="fas fa-weight-hanging me-1" style="color: var(--ybt-text-muted);"></i> <strong>Weight:</strong> <?php echo $carton->total_weight ? number_format($carton->total_weight, 2) . ' kg' : '-'; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($carton->payment_amount > 0): ?>
                                        <span class="badge" style="background: rgba(11, 122, 112, 0.10); color: var(--ybt-primary); border: 1px solid rgba(11, 122, 112, 0.20);">
                                            <?php echo number_format($carton->payment_amount, 2) . ' ' . ($carton->payment_currency ?: 'USD'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--ybt-text-muted);" class="small">Not Set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($carton->payment_evidence): ?>
                                        <button class="button button-white button-small view-payment-evidence" data-images="<?php echo esc_attr($carton->payment_evidence); ?>">
                                            <i class="fas fa-receipt me-1" style="color: var(--ybt-primary);"></i> View
                                        </button>
                                        <?php if ($carton->status !== 'completed'): ?>
                                            <div class="mt-1">
                                                <button class="button button-small confirm-carton-payment w-100" data-batch="<?php echo esc_attr($carton->batch_id); ?>">
                                                    Confirm
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--ybt-text-muted);" class="small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_map = [
                                        'packed' => ['bg' => 'rgba(8, 145, 178, 0.10)', 'text' => '#0891B2'],
                                        'completed' => ['bg' => 'rgba(11, 122, 112, 0.10)', 'text' => '#0B7A70'],
                                        'packing_in_progress' => ['bg' => 'rgba(212, 168, 67, 0.10)', 'text' => '#D4A843'],
                                    ];
                                    $style = $status_map[$carton->status] ?? ['bg' => 'rgba(255,255,255,0.5)', 'text' => '#6b7280'];
                                    ?>
                                    <span class="badge" style="background: <?php echo esc_attr($style['bg']); ?>; color: <?php echo esc_attr($style['text']); ?>; border: 1px solid <?php echo esc_attr($style['text']); ?>20;">
                                        <?php echo esc_html(ucwords(str_replace('_', ' ', $carton->status))); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    // Inline DB call kept from original
                                    $weight_image = $wpdb->get_var($wpdb->prepare(
                                        "SELECT weight_image FROM {$wpdb->prefix}ybt_tracking WHERE batch_id = %s AND weight_image IS NOT NULL LIMIT 1",
                                        $carton->batch_id
                                    ));
                                    if ($weight_image):
                                    ?>
                                        <a href="#" data-fullscreen="<?php echo esc_js($weight_image); ?>" href="#">
                                            <img src="<?php echo esc_url($weight_image); ?>" class="rounded border" style="width: 40px; height: 40px; object-fit: cover; border-color: rgba(0,0,0,0.06) !important;">
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--ybt-text-muted);" class="text-center d-block">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-3 text-end">
                                    <button type="button" class="button button-white button-small view-batch-details" data-batch-id="<?php echo esc_attr($carton->batch_id); ?>">
                                        Details <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="10" class="text-center p-5" style="color: var(--ybt-text-muted);">No cartons or batches found matching your criteria.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination moved outside card -->
    <?php if ($total_pages > 1): ?>
        <div class="mt-3 d-flex justify-content-center">
            <?php
            echo '<div class="pagination-wrapper">' . paginate_links(array(
                'base' => add_query_arg('paged', '%#%'),
                'format' => '',
                'prev_text' => '<span class="button button-white">&laquo; Prev</span>',
                'next_text' => '<span class="button button-white">Next &raquo;</span>',
                'total' => $total_pages,
                'current' => $current_page
            )) . '</div>';
            ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODERN MODALS -->
<!-- Payment Modal -->
<div class="modal fade" id="paymentEvidenceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-receipt me-2" style="color: var(--ybt-primary);"></i>Payment Evidence</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center" id="payment-evidence-gallery">
        <!-- Content -->
      </div>
      <div class="modal-footer">
        <button type="button" class="button button-white" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="cartonDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-box me-2" style="color: var(--ybt-primary);"></i>Batch Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="cartons-container">
        <!-- Content -->
      </div>
      <div class="modal-footer">
        <button type="button" class="button button-white" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Image Modal Wrapper for custom fullscreen -->
<div id="custom-image-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:100000; align-items:center; justify-content:center;">
    <img id="custom-image-view" src="" style="max-width:90%; max-height:90%; border-radius:8px;">
</div>

<!-- JS extracted to admin-page-manage-cartons.js and enqueued via wp_enqueue_script -->

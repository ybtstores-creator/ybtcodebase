<?php
if (!defined('ABSPATH')) exit;

// NOTE: Authentication redirect is handled by YBT_Core::handle_authentication_redirects()
// via 'template_redirect' hook at priority 5. Do NOT add wp_redirect() here.

$current_user = wp_get_current_user();
global $wpdb;

// Pagination with security
$per_page = 25;
$current_page = max(1, get_query_var('paged') ? intval(get_query_var('paged')) : 1);
$offset = ($current_page - 1) * $per_page;

// SECURITY FIX: Properly prepared query
$items = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'not_received'
    ORDER BY date_added DESC
    LIMIT %d OFFSET %d",
    $current_user->ID,
    $current_user->user_login,
    $per_page,
    $offset
));

$total_items = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking
    WHERE (user_id = %d OR username = %s) AND status = 'not_received'",
    $current_user->ID,
    $current_user->user_login
));
$total_pages = ceil($total_items / $per_page);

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
<div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="mb-0" style="color: #1e293b; font-weight: 800;">
                <i class="fas fa-clock text-warning me-2"></i>Awaiting Arrival
            </h2>
            <div class="badge bg-warning bg-opacity-10 text-dark rounded-pill px-4 py-2" style="border: 1px solid rgba(0,0,0,0.05);">
                Total Pending: <?php echo esc_html(number_format($total_items)); ?>
            </div>
        </div>

<div class="glass-card">
<div class="info-card-header bg-white border-bottom d-flex justify-content-between align-items-center">
<span class="fw-bold text-muted">Awaiting Arrival</span>
<a href="<?php echo esc_url(home_url('/add-tracking/')); ?>" class="btn btn-sm btn-primary rounded-pill px-3">
<i class="fas fa-plus me-1"></i> Add New
</a>
</div>
<div class="info-card-body p-0">
<?php if ($items): ?>
<div class="table-responsive">
<table class="table table-hover mb-0 align-middle">
<thead class="bg-light text-muted small text-uppercase" style="letter-spacing: 0.5px;">
<tr>
<th class="ps-4 py-3">Tracking Number</th>
<th class="py-3">Description</th>
<th class="text-end pe-4 py-3">Date Added</th>
</tr>
</thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
<td class="ps-4">
<div class="fw-bold text-dark fs-5"><?php echo esc_html($item->tracking_number); ?></div>
</td>
<td>
<div class="text-muted"><?php echo esc_html($item->description ?: 'No description'); ?></div>
</td>
<td class="text-end pe-4">
<div class="text-dark fw-medium"><?php echo esc_html(date('M j, Y', strtotime($item->date_added))); ?></div>
<div class="text-muted small"><?php echo esc_html(date('h:i A', strtotime($item->date_added))); ?></div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php else: ?>
<div class="p-5 text-center text-muted">
<i class="fas fa-clock fa-4x mb-4 opacity-25"></i>
<h4>No pending items</h4>
<p>Add tracking numbers for items you are expecting.</p>
<a href="<?php echo esc_url(home_url('/add-tracking/')); ?>" class="btn btn-outline-primary rounded-pill mt-2">Add Tracking Number</a>
</div>
<?php endif; ?>
</div>
</div>

<!-- Pagination with Security -->
<?php if ($total_pages > 1): ?>
<nav class="mt-5 d-flex justify-content-center">
<?php
echo paginate_links(array(
    'base' => str_replace(999999999, '%#%', esc_url(get_pagenum_link(999999999))),
    'format' => 'page/%#%/',
    'current' => $current_page,
    'total' => $total_pages,
    'prev_text' => '<i class="fas fa-chevron-left"></i>',
    'next_text' => '<i class="fas fa-chevron-right"></i>',
    'type' => 'list',
    'end_size' => 1,
    'mid_size' => 1
));
?>
</nav>
<?php endif; ?>
</div>
</div>

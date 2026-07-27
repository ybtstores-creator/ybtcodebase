<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

global $wpdb;

// Enqueue Enhanced CSS

// Get user filter
$selected_user = isset($_GET['user']) ? sanitize_text_field($_GET['user']) : '';
$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';

// Build query conditions
$where_conditions = array();
$where_values = array();

if ($selected_user && $selected_user !== 'all') {
    if ($selected_user === 'anonymous') {
        $where_conditions[] = "(user_id IS NULL AND (username IS NULL OR username = '' OR username = 'N/A' OR username = 'Anonymous'))";
    } else {
        $where_conditions[] = "username = %s";
        $where_values[] = $selected_user;
    }
}

if ($status_filter) {
    $where_conditions[] = "status = %s";
    $where_values[] = $status_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get tracking data
$query = "SELECT * FROM {$wpdb->prefix}ybt_tracking $where_clause ORDER BY username, status, tracking_number";

if (!empty($where_values)) {
    $tracking_items = $wpdb->get_results($wpdb->prepare($query, $where_values));
} else {
    $tracking_items = $wpdb->get_results($query);
}

// Get all users for filter dropdown
$all_users = $wpdb->get_results("SELECT DISTINCT username FROM {$wpdb->prefix}ybt_tracking WHERE username IS NOT NULL ORDER BY username");

// Group items by user
$users_data = array();
foreach ($tracking_items as $item) {
    $raw_username = $item->username;
    $username = (!$raw_username || $raw_username === '' || $raw_username === 'N/A' || $raw_username === 'Anonymous') ? 'Anonymous' : $raw_username;
    if (!isset($users_data[$username])) {
        $users_data[$username] = array(
            'total' => 0,
            'not_received' => 0,
            'received' => 0,
            'packing_in_progress' => 0,
            'packed' => 0,
            'completed' => 0,
            'items' => array()
        );
    }
    $users_data[$username]['total']++;

    // Safety check for dynamic statuses
    if (!isset($users_data[$username][$item->status])) {
        $users_data[$username][$item->status] = 0;
    }

    $users_data[$username][$item->status]++;
    $users_data[$username]['items'][] = $item;
}
?>

<style>
.ybt-admin-wrapper {
    background: var(--ybt-bg);
    min-height: 100vh;
    padding: 0;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary), var(--ybt-secondary));
    padding: 40px 32px 32px;
    margin-bottom: 32px;
    display: flex;
    align-items: center;
    gap: 20px;
    position: relative;
    overflow: hidden;
}

.ybt-hero-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-header::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 20%;
    width: 300px;
    height: 300px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-icon {
    width: 64px;
    height: 64px;
    background: rgba(255,255,255,0.18);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #fff;
    position: relative;
    z-index: 1;
    flex-shrink: 0;
}

.ybt-hero-text {
    position: relative;
    z-index: 1;
}

.ybt-hero-text h1 {
    font-size: 2rem;
    font-weight: 700;
    color: #fff;
    margin: 0 0 4px;
    letter-spacing: -0.02em;
}

.ybt-hero-text p {
    font-size: 0.95rem;
    color: rgba(255,255,255,0.82);
    margin: 0;
}

.ybt-admin-container {
    padding: 0 32px 40px;
}

.glass-card {
    background: var(--ybt-glass-bg);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--ybt-glass-border);
    border-radius: var(--ybt-radius);
    box-shadow: var(--ybt-glass-shadow);
    margin-bottom: 24px;
    overflow: hidden;
    transition: box-shadow 0.25s ease, transform 0.25s ease;
}

.glass-card:hover {
    box-shadow: 0 12px 40px rgba(11, 122, 112, 0.16);
    transform: translateY(-2px);
}

.info-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    font-weight: 600;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-card-header.bg-white {
    background: rgba(255,255,255,0.5) !important;
    backdrop-filter: blur(8px);
}

.info-card-body {
    padding: 20px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.admin-stat-card {
    background: var(--ybt-glass-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.5);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.admin-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(11, 122, 112, 0.12);
}

.stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}

.bg-primary-light {
    background: rgba(var(--ybt-primary-rgb), 0.12);
    color: var(--ybt-primary);
}

.bg-success-light {
    background: rgba(16, 185, 129, 0.12);
    color: #10b981;
}

.stat-content h3 {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--ybt-text);
    margin: 0;
    line-height: 1.2;
}

.stat-content p {
    font-size: 0.82rem;
    color: var(--ybt-text-muted);
    margin: 2px 0 0;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-weight: 500;
}

.filter-form select,
.filter-form input[type="text"] {
    background: rgba(255,255,255,0.6);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 0.9rem;
    color: var(--ybt-text);
    transition: border-color 0.2s, box-shadow 0.2s;
}

.filter-form select:focus,
.filter-form input[type="text"]:focus {
    border-color: var(--ybt-primary);
    box-shadow: 0 0 0 3px rgba(var(--ybt-primary-rgb), 0.15);
    outline: none;
}

.form-label {
    color: var(--ybt-text-muted) !important;
}

.user-group {
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.user-group:last-child {
    border-bottom: none;
}

.user-header {
    transition: background 0.2s ease;
}

.user-header:hover {
    background: rgba(var(--ybt-primary-rgb), 0.04) !important;
}

.user-avatar i {
    color: var(--ybt-primary) !important;
    opacity: 0.6;
}

.user-details {
    background: rgba(248, 250, 252, 0.6) !important;
    backdrop-filter: blur(8px);
}

.toggle-icon {
    transition: transform 0.25s ease;
}

.badge-glass {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 600;
    backdrop-filter: blur(6px);
    border: 1px solid rgba(0,0,0,0.05);
}

.text-danger { color: #ef4444 !important; }
.text-warning { color: var(--ybt-gold) !important; }
.text-info { color: #0891b2 !important; }
.text-success { color: #10b981 !important; }
.text-muted { color: var(--ybt-text-muted) !important; }
.text-primary { color: var(--ybt-primary) !important; }

.table.admin-table {
    border-collapse: collapse;
}

.table.admin-table thead th {
    background: rgba(var(--ybt-primary-rgb), 0.06);
    border-bottom: 2px solid rgba(var(--ybt-primary-rgb), 0.15);
    font-weight: 600;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ybt-text-muted);
    padding: 12px 16px;
}

.table.admin-table tbody td {
    padding: 12px 16px;
    border-bottom: 1px solid rgba(0,0,0,0.04);
    font-size: 0.88rem;
    color: var(--ybt-text);
}

.table.admin-table tbody tr:hover {
    background: rgba(var(--ybt-primary-rgb), 0.03);
}

.admin-stat-card .stat-content .small {
    color: var(--ybt-text-muted);
}

.text-primary { color: var(--ybt-primary) !important; }
.text-secondary { color: var(--ybt-secondary) !important; }
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="ybt-hero-text">
            <h1>User Summary</h1>
            <p>Track shipments and user activity across your store</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <!-- Filters -->
        <div class="glass-card" style="overflow: visible;">
            <div class="info-card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="fas fa-filter me-2 text-primary"></i>Analytics Filters</span>
            </div>
            <div class="info-card-body">
                <form method="GET" class="filter-form d-flex gap-3 align-items-end flex-wrap">
                    <input type="hidden" name="page" value="ybt-user-summary">

                    <div style="flex: 1; min-width: 200px;">
                        <label class="form-label small fw-bold text-muted text-uppercase">User</label>
                        <select name="user" class="w-100">
                            <option value="all">All Users</option>
                            <option value="anonymous" <?php selected($selected_user, 'anonymous'); ?>>Anonymous</option>
                            <?php foreach ($all_users as $user): ?>
                                <option value="<?php echo esc_attr($user->username); ?>" <?php selected($selected_user, $user->username); ?>>
                                    <?php echo esc_html($user->username); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="flex: 1; min-width: 200px;">
                        <label class="form-label small fw-bold text-muted text-uppercase">Status</label>
                        <select name="status" class="w-100">
                            <option value="">All Statuses</option>
                            <option value="not_received" <?php selected($status_filter, 'not_received'); ?>>Not Received</option>
                            <option value="received" <?php selected($status_filter, 'received'); ?>>Received</option>
                            <option value="packed" <?php selected($status_filter, 'packed'); ?>>Packed</option>
                            <option value="completed" <?php selected($status_filter, 'completed'); ?>>Completed</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="button button-primary">Apply Filters</button>
                        <a href="<?php echo admin_url('admin.php?page=ybt-user-summary'); ?>" class="button">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="glass-card">
            <div class="info-card-header bg-white">
                <span><i class="fas fa-globe me-2 text-secondary"></i>Global Overview</span>
            </div>
            <div class="info-card-body">
                <div class="stats-grid">
                    <div class="admin-stat-card">
                        <div class="stat-icon bg-primary-light">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($users_data); ?></h3>
                            <p>Active Users</p>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="stat-icon bg-success-light">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($tracking_items); ?></h3>
                            <p>Total Items</p>
                        </div>
                    </div>

                    <!-- Breakdown -->
                    <div class="admin-stat-card">
                        <div class="stat-content w-100">
                             <div class="d-flex justify-content-between mb-1">
                                 <span class="text-danger small fw-bold">Not Received</span>
                                 <span class="fw-bold"><?php echo count(array_filter($tracking_items, function($i){return $i->status==='not_received';})); ?></span>
                             </div>
                             <div class="d-flex justify-content-between mb-1">
                                 <span class="text-warning small fw-bold">Received</span>
                                 <span class="fw-bold"><?php echo count(array_filter($tracking_items, function($i){return $i->status==='received';})); ?></span>
                             </div>
                             <div class="d-flex justify-content-between mb-1">
                                 <span class="text-info small fw-bold">Packed</span>
                                 <span class="fw-bold"><?php echo count(array_filter($tracking_items, function($i){return $i->status==='packed'||$i->status==='packing_in_progress';})); ?></span>
                             </div>
                             <div class="d-flex justify-content-between">
                                 <span class="text-success small fw-bold">Completed</span>
                                 <span class="fw-bold"><?php echo count(array_filter($tracking_items, function($i){return $i->status==='completed';})); ?></span>
                             </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Details -->
        <?php if ($users_data): ?>
            <div class="glass-card">
                <div class="info-card-header bg-white">
                    <span><i class="fas fa-list me-2 text-muted"></i>Detailed User Breakdown</span>
                </div>
                <div class="info-card-body p-0">
                    <?php foreach ($users_data as $username => $user_data): ?>
                        <div class="user-group">
                            <div class="user-header d-flex justify-content-between align-items-center p-3" style="cursor: pointer;" data-action="toggle-user-details" data-user="<?php echo esc_js(wp_hash($username)); ?>">
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar me-3">
                                        <i class="fas fa-user-circle fa-2x text-muted"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-0 fw-bold"><?php echo esc_html($username); ?></h4>
                                        <span class="text-muted small"><?php echo intval($user_data['total']); ?> Total Shipments</span>
                                    </div>
                                </div>
                                <div class="user-stats-summary d-flex gap-3">
                                    <?php if($user_data['not_received']): ?>
                                        <span class="badge bg-danger-subtle text-danger small"><?php echo intval($user_data['not_received']); ?> Pending</span>
                                    <?php endif; ?>
                                    <?php if($user_data['received']): ?>
                                        <span class="badge bg-warning-subtle text-warning small"><?php echo intval($user_data['received']); ?> Received</span>
                                    <?php endif; ?>
                                    <?php if($user_data['packing_in_progress'] || $user_data['packed']): ?>
                                        <span class="badge bg-info-subtle text-info small"><?php echo intval($user_data['packing_in_progress'] + $user_data['packed']); ?> Packing</span>
                                    <?php endif; ?>
                                    <?php if($user_data['completed']): ?>
                                        <span class="badge bg-success-subtle text-success small"><?php echo intval($user_data['completed']); ?> Sent</span>
                                    <?php endif; ?>
                                    <i class="fas fa-chevron-down ms-2 text-muted toggle-icon"></i>
                                </div>
                            </div>
                            <div class="user-details p-0" id="user-details-<?php echo esc_attr(wp_hash($username)); ?>" style="display: none;">
                                <table class="table admin-table mb-0" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>Tracking #</th>
                                            <th>Status</th>
                                            <th>Description</th>
                                            <th>Count</th>
                                            <th>Dates</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_data['items'] as $item): ?>
                                            <tr>
                                                <td><strong><?php echo esc_html($item->tracking_number); ?></strong></td>
                                                <td>
                                                    <?php
                                                    $s_class = 'secondary';
                                                    if($item->status=='received') $s_class='warning';
                                                    if($item->status=='packed') $s_class='info';
                                                    if($item->status=='completed') $s_class='success';
                                                    if($item->status=='not_received') $s_class='danger';
                                                    ?>
                                                    <span class="badge-glass text-<?php echo esc_attr($s_class); ?>">
                                                        <?php echo esc_html(ucwords(str_replace('_', ' ', $item->status))); ?>
                                                    </span>
                                                </td>
                                                <td class="text-muted small"><?php echo esc_html($item->description ?: '-'); ?></td>
                                                <td><?php echo esc_html($item->item_count ?: '1'); ?></td>
                                                <td>
                                                    <div class="d-flex flex-column small">
                                                        <span class="text-muted">Added: <?php echo date('M j', strtotime($item->date_added)); ?></span>
                                                        <?php if ($item->date_completed): ?>
                                                            <span class="text-success">Done: <?php echo date('M j', strtotime($item->date_completed)); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
             <div class="glass-card text-center p-5">
                <i class="fas fa-search fa-3x mb-3 text-muted opacity-25"></i>
                <h3 class="text-muted">No Data Found</h3>
                <p class="text-muted">Try adjusting your filters.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JS extracted to admin-page-user-summary.js and enqueued via wp_enqueue_script -->

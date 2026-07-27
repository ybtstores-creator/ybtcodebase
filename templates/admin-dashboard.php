<?php
/**
 * Professional Admin Dashboard Template - Rearranged
 * YBT Packer Service v3.0
 *
 * Premium layout with:
 * - Gradient hero header
 * - Hero stat cards with brand colors
 * - Activity log with modern table
 * - Quick actions sidebar
 */

if (!defined('ABSPATH')) {
    exit('Direct access denied.');
}

if (!current_user_can('manage_options')) {
    wp_die(__('You do not have sufficient permissions to access this page.', 'ybt-packer'));
}

global $wpdb;

$db_healthy = get_option('ybt_db_healthy', '1');
$tables_missing = ($db_healthy === '0');
$stats_error = false;
$error_message = '';

try {
    $stats_data = ybt_get_dashboard_stats();

    if ($stats_data === false) {
        $table_check = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->prefix . 'ybt_tracking'));
        if (!$table_check) {
             throw new Exception(__('Required database tables are missing.', 'ybt-packer'));
        }
        throw new Exception(__('Failed to retrieve statistics.', 'ybt-packer'));
    }

    $stats = $stats_data;
    $today_added = $stats_data['today_added'];
    $week_completed = $stats_data['week_completed'];

    $recent_activity = ybt_cache()->remember('ybt_admin_recent_activity', function() use ($wpdb) {
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.*, u.display_name as user_display_name
                 FROM {$wpdb->prefix}ybt_tracking t
                 LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
                 ORDER BY t.date_added DESC
                 LIMIT %d",
                10
            )
        );
    }, 300, 'dashboard');

} catch (Exception $e) {
    $stats_error = true;
    $error_message = $e->getMessage();
    $stats = array_fill_keys(['total', 'not_received', 'received', 'packing_in_progress', 'packed', 'completed'], 0);
    $today_added = $week_completed = 0;
    $recent_activity = array();
}
?>

<div class="wrap ybt-admin-wrapper" style="margin-top: 0; padding: 0;">

    <?php if ($stats_error): ?>
    <div class="ybt-alert ybt-alert-danger" style="margin: 16px 24px;">
        <i class="fas fa-exclamation-triangle ybt-alert-icon"></i>
        <div class="ybt-alert-content">
            <div class="ybt-alert-title"><?php _e('Database Status Alert', 'ybt-packer'); ?></div>
            <div class="ybt-alert-message"><?php echo esc_html($error_message); ?></div>
            <?php if ($tables_missing): ?>
            <button id="ybt-fix-db" class="ybt-btn ybt-btn-sm ybt-btn-primary" style="margin-top: 10px;">
                <i class="fas fa-tools"></i> <?php _e('Repair / Setup', 'ybt-packer'); ?>
            </button>
            <span id="ybt-fix-status" style="margin-left: 10px; font-weight: 600;"></span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Premium Gradient Header -->
    <div class="ybt-dashboard-hero">
        <div class="ybt-hero-content">
            <div class="ybt-hero-left">
                <h1><i class="fas fa-chart-line"></i> <?php _e('Management Console', 'ybt-packer'); ?></h1>
                <p><?php _e('Freight & Logistics Dashboard', 'ybt-packer'); ?></p>
            </div>
            <div class="ybt-hero-right">
                <div class="ybt-hero-stat">
                    <span class="ybt-hero-stat-value"><?php echo number_format($stats['total']); ?></span>
                    <span class="ybt-hero-stat-label"><?php _e('Total Parcels', 'ybt-packer'); ?></span>
                </div>
                <div class="ybt-hero-stat">
                    <span class="ybt-hero-stat-value"><?php echo number_format($today_added); ?></span>
                    <span class="ybt-hero-stat-label"><?php _e('Today', 'ybt-packer'); ?></span>
                </div>
                <div class="ybt-hero-stat">
                    <span class="ybt-hero-stat-value"><?php echo number_format($stats['completed']); ?></span>
                    <span class="ybt-hero-stat-label"><?php _e('Completed', 'ybt-packer'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Flow Cards -->
    <div class="ybt-status-flow">
        <div class="ybt-flow-card ybt-flow-pending">
            <div class="ybt-flow-icon"><i class="fas fa-clock"></i></div>
            <div class="ybt-flow-info">
                <span class="ybt-flow-count"><?php echo number_format($stats['not_received']); ?></span>
                <span class="ybt-flow-label"><?php _e('Pending', 'ybt-packer'); ?></span>
            </div>
            <div class="ybt-flow-arrow"><i class="fas fa-arrow-right"></i></div>
        </div>

        <div class="ybt-flow-card ybt-flow-received">
            <div class="ybt-flow-icon"><i class="fas fa-warehouse"></i></div>
            <div class="ybt-flow-info">
                <span class="ybt-flow-count"><?php echo number_format($stats['received']); ?></span>
                <span class="ybt-flow-label"><?php _e('Received', 'ybt-packer'); ?></span>
            </div>
            <div class="ybt-flow-arrow"><i class="fas fa-arrow-right"></i></div>
        </div>

        <div class="ybt-flow-card ybt-flow-packing">
            <div class="ybt-flow-icon"><i class="fas fa-box-open"></i></div>
            <div class="ybt-flow-info">
                <span class="ybt-flow-count"><?php echo number_format($stats['packing_in_progress']); ?></span>
                <span class="ybt-flow-label"><?php _e('Packing', 'ybt-packer'); ?></span>
            </div>
            <div class="ybt-flow-arrow"><i class="fas fa-arrow-right"></i></div>
        </div>

        <div class="ybt-flow-card ybt-flow-packed">
            <div class="ybt-flow-icon"><i class="fas fa-box"></i></div>
            <div class="ybt-flow-info">
                <span class="ybt-flow-count"><?php echo number_format($stats['packed']); ?></span>
                <span class="ybt-flow-label"><?php _e('Ready', 'ybt-packer'); ?></span>
            </div>
            <div class="ybt-flow-arrow"><i class="fas fa-arrow-right"></i></div>
        </div>

        <div class="ybt-flow-card ybt-flow-completed">
            <div class="ybt-flow-icon"><i class="fas fa-check-circle"></i></div>
            <div class="ybt-flow-info">
                <span class="ybt-flow-count"><?php echo number_format($stats['completed']); ?></span>
                <span class="ybt-flow-label"><?php _e('Sent', 'ybt-packer'); ?></span>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="ybt-dashboard-grid">

        <!-- Activity Log (Main Column) -->
        <div class="ybt-dashboard-main">
            <div class="ybt-card">
                <div class="ybt-card-header ybt-d-flex ybt-items-center ybt-justify-between">
                    <h3 class="ybt-card-title"><i class="fas fa-history"></i> <?php _e('Recent Activity', 'ybt-packer'); ?></h3>
                    <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking'); ?>" class="ybt-btn ybt-btn-sm ybt-btn-outline"><?php _e('View All', 'ybt-packer'); ?></a>
                </div>
                <div class="ybt-card-body" style="padding: 0;">
                    <?php if ($recent_activity): ?>
                        <table class="ybt-activity-table">
                            <thead>
                                <tr>
                                    <th><?php _e('Status', 'ybt-packer'); ?></th>
                                    <th><?php _e('Tracking', 'ybt-packer'); ?></th>
                                    <th><?php _e('User', 'ybt-packer'); ?></th>
                                    <th><?php _e('Time', 'ybt-packer'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activity as $item): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $status_class = 'ybt-status-' . $item->status;
                                        $status_label = ucwords(str_replace('_', ' ', $item->status));
                                        ?>
                                        <span class="ybt-status-badge <?php echo esc_attr($status_class); ?>">
                                            <?php echo esc_html($status_label); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html($item->tracking_number); ?></strong>
                                        <?php if($item->description): ?>
                                            <br><small style="color: var(--ybt-text-muted);"><?php echo esc_html(wp_trim_words($item->description, 4)); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($item->user_display_name): ?>
                                            <div class="ybt-d-flex ybt-items-center ybt-gap-2">
                                                <div class="ybt-avatar-sm"><?php echo strtoupper(substr($item->user_display_name, 0, 1)); ?></div>
                                                <span><?php echo esc_html($item->user_display_name); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--ybt-text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--ybt-text-muted); white-space: nowrap;">
                                        <?php echo human_time_diff(strtotime($item->date_added), current_time('timestamp')) . ' ago'; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="ybt-empty-state">
                            <i class="fas fa-inbox"></i>
                            <p><?php _e('No recent activity found.', 'ybt-packer'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="ybt-dashboard-sidebar">

            <!-- Quick Actions -->
            <div class="ybt-card">
                <div class="ybt-card-header">
                    <h3 class="ybt-card-title"><i class="fas fa-bolt" style="color: var(--ybt-gold);"></i> <?php _e('Quick Actions', 'ybt-packer'); ?></h3>
                </div>
                <div class="ybt-card-body">
                    <div class="ybt-actions-grid">
                        <a href="<?php echo admin_url('admin.php?page=ybt-add-tracking'); ?>" class="ybt-action-item">
                            <div class="ybt-action-icon ybt-action-primary"><i class="fas fa-plus"></i></div>
                            <span><?php _e('Add Parcel', 'ybt-packer'); ?></span>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-process-packing'); ?>" class="ybt-action-item">
                            <div class="ybt-action-icon ybt-action-gold"><i class="fas fa-box-open"></i></div>
                            <span><?php _e('Process', 'ybt-packer'); ?></span>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-payment-evidence'); ?>" class="ybt-action-item">
                            <div class="ybt-action-icon ybt-action-indigo"><i class="fas fa-receipt"></i></div>
                            <span><?php _e('Payments', 'ybt-packer'); ?></span>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-barcode-scanner'); ?>" class="ybt-action-item">
                            <div class="ybt-action-icon ybt-action-teal"><i class="fas fa-qrcode"></i></div>
                            <span><?php _e('Scan', 'ybt-packer'); ?></span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- System Tools -->
            <div class="ybt-card">
                <div class="ybt-card-header">
                    <h3 class="ybt-card-title"><i class="fas fa-cog" style="color: var(--ybt-text-muted);"></i> <?php _e('System', 'ybt-packer'); ?></h3>
                </div>
                <div class="ybt-card-body" style="padding: 0;">
                    <div class="ybt-tools-list">
                        <a href="<?php echo admin_url('admin.php?page=ybt-settings'); ?>" class="ybt-tool-item">
                            <i class="fas fa-sliders-h"></i>
                            <span><?php _e('Settings', 'ybt-packer'); ?></span>
                            <i class="fas fa-chevron-right ybt-tool-arrow"></i>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-user-summary'); ?>" class="ybt-tool-item">
                            <i class="fas fa-users"></i>
                            <span><?php _e('Users', 'ybt-packer'); ?></span>
                            <i class="fas fa-chevron-right ybt-tool-arrow"></i>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-messages'); ?>" class="ybt-tool-item">
                            <i class="fas fa-bullhorn"></i>
                            <span><?php _e('Broadcast', 'ybt-packer'); ?></span>
                            <i class="fas fa-chevron-right ybt-tool-arrow"></i>
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=ybt-analytics'); ?>" class="ybt-tool-item">
                            <i class="fas fa-chart-bar"></i>
                            <span><?php _e('Analytics', 'ybt-packer'); ?></span>
                            <i class="fas fa-chevron-right ybt-tool-arrow"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
/* Dashboard Hero Header — Glassmorphism */
.ybt-dashboard-hero {
    background: var(--ybt-gradient-hero);
    color: var(--ybt-text-inverse);
    padding: var(--ybt-space-10) var(--ybt-space-8);
    margin: 0;
    position: relative;
    overflow: hidden;
    border-radius: 0 0 var(--ybt-radius-2xl) var(--ybt-radius-2xl);
}
.ybt-dashboard-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: rgba(255,255,255,0.04);
    border-radius: 50%;
}
.ybt-dashboard-hero::after {
    content: '';
    position: absolute;
    bottom: -60%;
    left: 10%;
    width: 400px;
    height: 400px;
    background: rgba(255,255,255,0.03);
    border-radius: 50%;
}
.ybt-hero-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
    max-width: 1200px;
    margin: 0 auto;
}
.ybt-hero-left h1 {
    font-size: 30px;
    font-weight: 700;
    margin: 0 0 6px;
    letter-spacing: -0.025em;
}
.ybt-hero-left p {
    margin: 0;
    opacity: 0.8;
    font-size: 15px;
}
.ybt-hero-right {
    display: flex;
    gap: var(--ybt-space-9);
}
.ybt-hero-stat {
    text-align: center;
}
.ybt-hero-stat-value {
    display: block;
    font-size: 36px;
    font-weight: 700;
    line-height: 1.2;
}
.ybt-hero-stat-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    opacity: 0.75;
}

/* Status Flow Cards — Glassmorphism */
.ybt-status-flow {
    display: flex;
    gap: 0;
    padding: 0 var(--ybt-space-8);
    margin: -24px 0 var(--ybt-space-7);
    position: relative;
    z-index: 2;
    overflow-x: auto;
}
.ybt-flow-card {
    flex: 1;
    display: flex;
    align-items: center;
    gap: var(--ybt-space-3);
    padding: var(--ybt-space-5) var(--ybt-space-6);
    background: var(--ybt-glass-bg);
    backdrop-filter: var(--ybt-glass-blur);
    -webkit-backdrop-filter: var(--ybt-glass-blur);
    border: 1px solid var(--ybt-glass-border);
    box-shadow: var(--ybt-shadow-glass);
    transition: var(--ybt-transition);
    min-width: 150px;
}
.ybt-flow-card:first-child { border-radius: var(--ybt-radius-lg) 0 0 var(--ybt-radius-lg); }
.ybt-flow-card:last-child { border-radius: 0 var(--ybt-radius-lg) var(--ybt-radius-lg) 0; }
.ybt-flow-card:not(:last-child) { border-right: none; }
.ybt-flow-card:hover { background: rgba(255, 255, 255, 0.88); z-index: 1; transform: translateY(-2px); box-shadow: var(--ybt-shadow-lg); }
.ybt-flow-icon {
    width: 44px;
    height: 44px;
    border-radius: var(--ybt-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.ybt-flow-pending .ybt-flow-icon { background: #FFF7ED; color: #F97316; }
.ybt-flow-received .ybt-flow-icon { background: #F0FDF4; color: #22C55E; }
.ybt-flow-packing .ybt-flow-icon { background: #FFFBEB; color: #F59E0B; }
.ybt-flow-packed .ybt-flow-icon { background: #EFF6FF; color: #3B82F6; }
.ybt-flow-completed .ybt-flow-icon { background: #F5F3FF; color: #8B5CF6; }
.ybt-flow-info { flex: 1; }
.ybt-flow-count {
    display: block;
    font-size: 22px;
    font-weight: 700;
    color: var(--ybt-text-primary);
    line-height: 1.2;
}
.ybt-flow-label {
    font-size: 12px;
    color: var(--ybt-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.ybt-flow-arrow {
    color: var(--ybt-text-muted);
    opacity: 0.4;
    font-size: 12px;
}

/* Dashboard Grid */
.ybt-dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: var(--ybt-space-7);
    padding: 0 var(--ybt-space-8) var(--ybt-space-8);
    max-width: 1200px;
    margin: 0 auto;
}
.ybt-dashboard-main { min-width: 0; }
.ybt-dashboard-sidebar { display: flex; flex-direction: column; gap: var(--ybt-space-6); }

/* Activity Table */
.ybt-activity-table {
    width: 100%;
    border-collapse: collapse;
}
.ybt-activity-table thead {
    background: rgba(241, 245, 249, 0.7);
}
.ybt-activity-table th {
    padding: var(--ybt-space-4) var(--ybt-space-5);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--ybt-text-muted);
    text-align: left;
    border-bottom: 1px solid var(--ybt-border);
}
.ybt-activity-table td {
    padding: var(--ybt-space-4) var(--ybt-space-5);
    font-size: 14px;
    border-bottom: 1px solid var(--ybt-border-light);
    vertical-align: middle;
}
.ybt-activity-table tbody tr {
    transition: var(--ybt-transition-fast);
}
.ybt-activity-table tbody tr:hover {
    background: rgba(241, 245, 249, 0.5);
}
.ybt-activity-table tbody tr:last-child td {
    border-bottom: none;
}

/* Avatar */
.ybt-avatar-sm {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--ybt-primary-subtle);
    color: var(--ybt-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
    flex-shrink: 0;
}

/* Quick Actions Grid — Glassmorphism */
.ybt-actions-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.ybt-action-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: var(--ybt-space-3);
    padding: var(--ybt-space-5) var(--ybt-space-3);
    border-radius: var(--ybt-radius-lg);
    background: rgba(255, 255, 255, 0.5);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.4);
    text-decoration: none;
    color: var(--ybt-text-primary);
    font-size: 12px;
    font-weight: 500;
    transition: var(--ybt-transition);
}
.ybt-action-item:hover {
    background: var(--ybt-primary-muted);
    color: var(--ybt-primary);
    transform: translateY(-3px);
    box-shadow: var(--ybt-shadow-primary);
    border-color: var(--ybt-primary-muted);
}
.ybt-action-icon {
    width: 44px;
    height: 44px;
    border-radius: var(--ybt-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}
.ybt-action-primary { background: var(--ybt-primary-subtle); color: var(--ybt-primary); }
.ybt-action-gold { background: var(--ybt-gold-light); color: var(--ybt-warning); }
.ybt-action-indigo { background: #EEF2FF; color: var(--ybt-secondary); }
.ybt-action-teal { background: var(--ybt-primary-subtle); color: var(--ybt-primary); }

/* Tools List */
.ybt-tools-list {
    display: flex;
    flex-direction: column;
}
.ybt-tool-item {
    display: flex;
    align-items: center;
    gap: var(--ybt-space-3);
    padding: var(--ybt-space-4) var(--ybt-space-5);
    text-decoration: none;
    color: var(--ybt-text-primary);
    font-size: 14px;
    transition: var(--ybt-transition-fast);
    border-bottom: 1px solid var(--ybt-border-light);
}
.ybt-tool-item:last-child { border-bottom: none; }
.ybt-tool-item:hover {
    background: var(--ybt-primary-muted);
    color: var(--ybt-primary);
}
.ybt-tool-item i:first-child {
    width: 20px;
    text-align: center;
    color: var(--ybt-text-muted);
}
.ybt-tool-item span { flex: 1; }
.ybt-tool-arrow {
    font-size: 10px;
    color: var(--ybt-text-muted);
    opacity: 0;
    transition: all 0.2s ease;
}
.ybt-tool-item:hover .ybt-tool-arrow {
    opacity: 1;
    transform: translateX(3px);
}

/* Empty State */
.ybt-empty-state {
    text-align: center;
    padding: var(--ybt-space-12) var(--ybt-space-6);
    color: var(--ybt-text-muted);
}
.ybt-empty-state i {
    font-size: 52px;
    opacity: 0.25;
    margin-bottom: var(--ybt-space-4);
    display: block;
}
.ybt-empty-state p { margin: 0; font-size: 15px; }

/* Responsive */
@media (max-width: 1024px) {
    .ybt-dashboard-grid {
        grid-template-columns: 1fr;
    }
    .ybt-hero-content {
        flex-direction: column;
        gap: 24px;
        text-align: center;
    }
    .ybt-hero-right { justify-content: center; }
    .ybt-status-flow {
        margin-left: 32px;
        margin-right: 32px;
    }
}
@media (max-width: 768px) {
    .ybt-status-flow {
        flex-wrap: wrap;
        gap: 8px;
        padding: 0;
        margin: -12px 16px 16px;
    }
    .ybt-flow-card {
        border-radius: 10px !important;
        border-right: 1px solid var(--ybt-border) !important;
        min-width: calc(50% - 4px);
        flex: unset;
    }
    .ybt-flow-arrow { display: none; }
    .ybt-hero-stat-value { font-size: 24px; }
}
</style>

<!-- JS extracted to admin-page-dashboard.js and enqueued via wp_enqueue_script -->

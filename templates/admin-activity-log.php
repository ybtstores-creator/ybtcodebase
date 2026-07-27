<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

global $wpdb;
$per_page = 50;
$page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
$offset = ($page - 1) * $per_page;

$total = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_activity_log");
$activities = $wpdb->get_results($wpdb->prepare(
    "SELECT a.*, u.user_login FROM {$wpdb->prefix}ybt_activity_log a
     LEFT JOIN {$wpdb->users} u ON a.user_id = u.ID
     ORDER BY a.date_created DESC LIMIT %d OFFSET %d",
    $per_page, $offset
));
?>
<div class="wrap ybt-admin-wrapper">
    <div style="background: linear-gradient(135deg, #0B7A70 0%, #0891B2 100%); border-radius: var(--ybt-radius-xl); padding: 40px 48px; margin-bottom: var(--ybt-space-6); color: white; position: relative; overflow: hidden; box-shadow: var(--ybt-shadow-colored);">
        <div style="position: absolute; top: -40px; right: -40px; width: 200px; height: 200px; background: rgba(255,255,255,0.08); border-radius: 50%;"></div>
        <div style="position: absolute; bottom: -60px; left: 30%; width: 300px; height: 300px; background: rgba(255,255,255,0.04); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; gap: 16px; position: relative; z-index: 1;">
            <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: var(--ybt-radius-lg); display: flex; align-items: center; justify-content: center; font-size: 24px; border: 1px solid rgba(255,255,255,0.2);">
                <i class="fas fa-history"></i>
            </div>
            <div>
                <h1 style="margin: 0; font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.03em;">Activity Log</h1>
                <p style="margin: 4px 0 0; font-size: 14px; opacity: 0.85;">Track all system actions and user activity</p>
            </div>
        </div>
    </div>

    <div class="ybt-card">
    <table class="ybt-table ybt-tbl">
        <thead>
            <tr>
                <th>Date/Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Description</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($activities): ?>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?php echo esc_html(date('M j, Y g:i A', strtotime($activity->date_created))); ?></td>
                        <td><?php echo esc_html($activity->user_login ?: 'Guest'); ?></td>
                        <td><strong><?php echo esc_html(ucwords(str_replace('_', ' ', $activity->action))); ?></strong></td>
                        <td><?php echo esc_html($activity->description); ?></td>
                        <td><?php echo esc_html($activity->ip_address); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No activity logs found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php
    $total_pages = ceil($total / $per_page);
    if ($total_pages > 1):
    ?>
    <div class="tablenav">
        <div class="tablenav-pages">
            <?php
            echo paginate_links(array(
                'base' => add_query_arg('paged', '%#%'),
                'format' => '',
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
                'total' => $total_pages,
                'current' => $page
            ));
            ?>
        </div>
    </div>
    <?php endif; ?>
    </div>

    <?php if (current_user_can('manage_options')): ?>
    <div class="ybt-card">
        <div style="border-bottom: 1px solid var(--ybt-border); padding: 10px 15px; background: var(--ybt-bg-hover);">
            <h2 style="margin: 0; font-size: 14px; line-height: 1.4; color: var(--ybt-text-primary);">Activity Log Troubleshooting & Debugging</h2>
        </div>
        <div style="padding: 15px; margin: 0;">
            <table class="ybt-table ybt-tbl" style="margin: 0;">
                <tr>
                    <th scope="row" style="width: 200px;">WordPress Debug Status</th>
                    <td>
                        <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
                            <span style="color: var(--ybt-primary); font-weight: 600;">&#10004; Enabled</span>
                        <?php else: ?>
                            <span style="color: var(--ybt-danger); font-weight: 600;">&#10008; Disabled</span>
                            <p class="description">Set <code>define('WP_DEBUG', true);</code> in <code>wp-config.php</code> to see detailed errors.</p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Error Logging</th>
                    <td>
                        <div style="margin-bottom: 5px;">
                            <strong>PHP Error Log:</strong> <code><?php echo esc_html(ini_get('error_log') ?: 'Not set'); ?></code>
                        </div>
                        <div>
                            <strong>WP Debug Log:</strong>
                            <?php if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG): ?>
                                <span style="color: var(--ybt-success);">Active</span> (<code>wp-content/debug.log</code>)
                            <?php else: ?>
                                <span style="color: var(--ybt-text-muted);">Inactive</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Database Table Status</th>
                    <td>
                        <?php
                        $table_name = $wpdb->prefix . 'ybt_activity_log';
                        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
                        if ($table_exists):
                            $table_info = $wpdb->get_results("DESCRIBE $table_name");
                            $columns = wp_list_pluck($table_info, 'Field');
                            $required = array('id', 'date_created', 'user_id', 'action', 'description', 'ip_address');
                            $missing = array_diff($required, $columns);
                        ?>
                            <div style="color: var(--ybt-success); font-weight: 600; margin-bottom: 5px;">&#10004; Table <code><?php echo esc_html($table_name); ?></code> exists.</div>
                            <div class="small-text">
                                <strong>Structure Check:</strong>
                                <?php if (empty($missing)): ?>
                                    <span style="color: var(--ybt-success);">All required columns present.</span>
                                <?php else: ?>
                                    <span style="color: var(--ybt-danger);">Missing columns: <?php echo implode(', ', $missing); ?></span>
                                <?php endif; ?>
                                <br>
                                <small style="color: var(--ybt-text-muted);">Detected Columns: <?php echo implode(', ', $columns); ?></small>
                            </div>
                        <?php else: ?>
                            <div style="color: var(--ybt-danger); font-weight: 600;">&#10008; Table <code><?php echo esc_html($table_name); ?></code> is missing!</div>
                            <p class="description">Try deactivating and reactivating the plugin to trigger table creation.</p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Connection Test</th>
                    <td>
                        <?php
                        // Simple connectivity test
                        $db_test = $wpdb->get_var("SELECT 1");
                        if ($db_test == 1):
                            $user_test = $wpdb->get_row("SELECT ID, user_login FROM {$wpdb->users} LIMIT 1");
                        ?>
                            <div style="color: var(--ybt-success); font-weight: 600;">&#10004; Database Connection OK</div>
                            <?php if ($user_test): ?>
                                <p class="description">Successfully queried <code><?php echo esc_html($wpdb->users); ?></code> table (Found user: <strong><?php echo esc_html($user_test->user_login); ?></strong>).</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="color: var(--ybt-danger); font-weight: 600;">&#10008; Database connection problematic.</div>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Data Integrity</th>
                    <td>
                        <strong>Row Count:</strong> <?php echo number_format($total); ?> records.<br>
                        <?php if ($total > 0 && !$activities): ?>
                            <span style="color: var(--ybt-danger);">Warning: Count is <?php echo $total; ?> but query returned no results. Check pagination/offset logic.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

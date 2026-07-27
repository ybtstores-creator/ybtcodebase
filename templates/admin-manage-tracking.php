<?php
if (!defined('ABSPATH')) exit;

/**
 * Tracking Management Template — Glassmorphism + Modern Clean
 * Hero header, status strip, collapsible filters, glass table card
 */

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'ybt-packer'));
}

global $wpdb;

// --- User Data (batch-fetch to avoid N+1) ---
$all_wp_users = get_users(array('fields' => array('ID', 'user_login', 'display_name')));
// Batch-fetch custom IDs in one query instead of per-user get_user_meta()
$user_ids = wp_list_pluck($all_wp_users, 'ID');
$custom_ids = array();
if (!empty($user_ids)) {
    $meta_results = $wpdb->get_results($wpdb->prepare(
        "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE user_id IN (" . implode(',', array_fill(0, count($user_ids), '%d')) . ") AND meta_key = 'ybt_custom_user_id'",
        $user_ids
    ));
    foreach ($meta_results as $row) {
        $custom_ids[intval($row->user_id)] = $row->meta_value;
    }
}
foreach ($all_wp_users as $user) {
    $user->custom_id = esc_attr($custom_ids[$user->ID] ?? '');
}

// --- Request Parameters ---
$status_filter          = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
$user_filter            = isset($_GET['user']) ? sanitize_text_field(wp_unslash($_GET['user'])) : '';
$shipping_method_filter = isset($_GET['shipping_method']) ? sanitize_text_field(wp_unslash($_GET['shipping_method'])) : '';
$search                 = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
$date_from              = isset($_GET['date_from']) ? sanitize_text_field(wp_unslash($_GET['date_from'])) : '';
$date_to                = isset($_GET['date_to']) ? sanitize_text_field(wp_unslash($_GET['date_to'])) : '';
$date_type              = isset($_GET['date_type']) ? sanitize_text_field(wp_unslash($_GET['date_type'])) : 'date_added';

// --- Query Building ---
$where_conditions = array();
$where_values     = array();

if ($status_filter) { $where_conditions[] = "status = %s"; $where_values[] = $status_filter; }
if ($user_filter) {
    if ($user_filter === 'anonymous') { $where_conditions[] = "(user_id IS NULL AND (username IS NULL OR username = '' OR username = 'N/A'))"; }
    else { $where_conditions[] = "username = %s"; $where_values[] = $user_filter; }
}
if ($shipping_method_filter) {
    if ($shipping_method_filter === 'anonymous') { $where_conditions[] = "(shipping_method IS NULL OR shipping_method = '')"; }
    else { $where_conditions[] = "shipping_method = %s"; $where_values[] = $shipping_method_filter; }
}
$date_column = ($date_type === 'date_received') ? 'date_received' : 'date_added';
if ($date_from) { $where_conditions[] = "DATE($date_column) >= %s"; $where_values[] = $date_from; }
if ($date_to) { $where_conditions[] = "DATE($date_column) <= %s"; $where_values[] = $date_to; }
if ($search) {
    $where_conditions[] = "(tracking_number LIKE %s OR username LIKE %s OR user_id IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'ybt_custom_user_id' AND meta_value LIKE %s))";
    $like = '%' . $wpdb->esc_like($search) . '%';
    $where_values[] = $like; $where_values[] = $like; $where_values[] = $like;
}
$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// --- Pagination ---
$per_page = 25;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;
$total_items = !empty($where_values) ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking $where_clause", $where_values)) : $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ybt_tracking $where_clause");
$total_pages = ceil($total_items / $per_page);

// --- Sorting ---
$sort = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'date_added';
$allowed = array('tracking_number','username','date_added','date_received','status');
$sort_field = in_array($sort, $allowed) ? $sort : 'date_added';
$order = ($sort_field === 'username') ? "ORDER BY COALESCE(username, 'zzz') ASC" : "ORDER BY $sort_field DESC";
$query = "SELECT * FROM {$wpdb->prefix}ybt_tracking $where_clause $order LIMIT %d OFFSET %d";
$where_values[] = $per_page; $where_values[] = $offset;
$tracking_items = $wpdb->get_results($wpdb->prepare($query, $where_values));

// --- Status Counts ---
$all_counts = $wpdb->get_row("SELECT COUNT(*) as total, SUM(CASE WHEN status='not_received' THEN 1 ELSE 0 END) as not_received, SUM(CASE WHEN status='received' THEN 1 ELSE 0 END) as received, SUM(CASE WHEN status='packing_in_progress' THEN 1 ELSE 0 END) as packing, SUM(CASE WHEN status='packed' THEN 1 ELSE 0 END) as packed, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM {$wpdb->prefix}ybt_tracking");

$is_filtered = !empty($status_filter) || !empty($user_filter) || !empty($shipping_method_filter) || !empty($search) || !empty($date_from) || !empty($date_to);
?>



<div class="ybt-admin-wrapper ybt-tm">

    <!-- Hero -->
    <div class="ybt-tm-hero">
        <div class="ybt-tm-hero-row">
            <div>
                <h1><i class="fas fa-qrcode"></i> <?php _e('Tracking Management', 'ybt-packer'); ?></h1>
                <p><?php _e('Manage, filter and bulk-operate on all tracking numbers', 'ybt-packer'); ?></p>
            </div>
            <div class="ybt-tm-hero-btns">
                <button type="button" id="gen-pdf" class="ybt-tm-hero-btn"><i class="fas fa-file-pdf"></i> PDF</button>
                <button type="button" id="exp-csv" class="ybt-tm-hero-btn"><i class="fas fa-file-csv"></i> CSV</button>
                <a href="<?php echo admin_url('admin.php?page=ybt-add-tracking'); ?>" class="ybt-tm-hero-btn gold"><i class="fas fa-plus"></i> <?php _e('Add New', 'ybt-packer'); ?></a>
            </div>
        </div>
    </div>

    <!-- Status Strip -->
    <div class="ybt-tm-strip">
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking'); ?>" class="ybt-tm-pill <?php echo empty($status_filter)?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->total??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('All', 'ybt-packer'); ?></span>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking&status=not_received'); ?>" class="ybt-tm-pill <?php echo $status_filter==='not_received'?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->not_received??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('Pending', 'ybt-packer'); ?></span>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking&status=received'); ?>" class="ybt-tm-pill <?php echo $status_filter==='received'?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->received??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('Received', 'ybt-packer'); ?></span>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking&status=packing_in_progress'); ?>" class="ybt-tm-pill <?php echo $status_filter==='packing_in_progress'?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->packing??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('Packing', 'ybt-packer'); ?></span>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking&status=packed'); ?>" class="ybt-tm-pill <?php echo $status_filter==='packed'?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->packed??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('Packed', 'ybt-packer'); ?></span>
        </a>
        <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking&status=completed'); ?>" class="ybt-tm-pill <?php echo $status_filter==='completed'?'active':''; ?>">
            <span class="ybt-tm-pill-val"><?php echo number_format($all_counts->completed??0); ?></span>
            <span class="ybt-tm-pill-lbl"><?php _e('Completed', 'ybt-packer'); ?></span>
        </a>
    </div>

    <!-- Filters -->
    <div class="ybt-tm-filters">
        <div class="ybt-tm-fhead" id="f-toggle">
            <div class="ybt-tm-fhead-left"><i class="fas fa-sliders-h"></i><span><?php _e('Filters', 'ybt-packer'); ?></span>
                <?php if ($is_filtered): ?><span class="ybt-tm-fbadge"><?php _e('Active', 'ybt-packer'); ?></span><?php endif; ?>
            </div>
            <i class="fas fa-chevron-down ybt-tm-fchev" id="f-chev"></i>
        </div>
        <div class="ybt-tm-fbody <?php echo $is_filtered?'open':''; ?>" id="f-body">
            <form method="GET">
                <input type="hidden" name="page" value="ybt-manage-tracking">
                <input type="hidden" name="paged" value="1">
                <div class="ybt-tm-fgrid">
                    <div class="ybt-tm-fg">
                        <label class="ybt-tm-fl"><?php _e('Status', 'ybt-packer'); ?></label>
                        <select name="status" class="ybt-tm-fs ybt-auto-submit">
                            <option value=""><?php _e('All Statuses', 'ybt-packer'); ?></option>
                            <option value="not_received" <?php selected($status_filter,'not_received'); ?>><?php _e('Not Received', 'ybt-packer'); ?></option>
                            <option value="received" <?php selected($status_filter,'received'); ?>><?php _e('Received', 'ybt-packer'); ?></option>
                            <option value="packing_in_progress" <?php selected($status_filter,'packing_in_progress'); ?>><?php _e('Packing', 'ybt-packer'); ?></option>
                            <option value="packed" <?php selected($status_filter,'packed'); ?>><?php _e('Packed', 'ybt-packer'); ?></option>
                            <option value="completed" <?php selected($status_filter,'completed'); ?>><?php _e('Completed', 'ybt-packer'); ?></option>
                        </select>
                    </div>
                    <div class="ybt-tm-fg">
                        <label class="ybt-tm-fl"><?php _e('Shipping', 'ybt-packer'); ?></label>
                        <select name="shipping_method" class="ybt-tm-fs ybt-auto-submit">
                            <option value=""><?php _e('All Methods', 'ybt-packer'); ?></option>
                            <option value="air" <?php selected($shipping_method_filter,'air'); ?>><?php _e('Air', 'ybt-packer'); ?></option>
                            <option value="sea" <?php selected($shipping_method_filter,'sea'); ?>><?php _e('Sea', 'ybt-packer'); ?></option>
                            <option value="anonymous" <?php selected($shipping_method_filter,'anonymous'); ?>><?php _e('Anonymous', 'ybt-packer'); ?></option>
                        </select>
                    </div>
                    <div class="ybt-tm-fg" style="grid-column:span 2;">
                        <label class="ybt-tm-fl"><?php _e('User', 'ybt-packer'); ?></label>
                        <div class="ybt-tm-user-search">
                            <input type="hidden" name="user" value="<?php echo esc_attr($user_filter); ?>">
                            <input type="text" class="ybt-tm-fi ybt-tm-user-search-input" placeholder="<?php _e('Type to search users...', 'ybt-packer'); ?>" value="<?php echo $user_filter ? esc_attr($user_filter) : ''; ?>">
                            <div class="ybt-tm-user-search-results"></div>
                        </div>
                    </div>
                    <div class="ybt-tm-fg">
                        <label class="ybt-tm-fl"><?php _e('Date Type', 'ybt-packer'); ?></label>
                        <select name="date_type" class="ybt-tm-fs">
                            <option value="date_added" <?php selected($date_type,'date_added'); ?>><?php _e('Date Added', 'ybt-packer'); ?></option>
                            <option value="date_received" <?php selected($date_type,'date_received'); ?>><?php _e('Date Received', 'ybt-packer'); ?></option>
                        </select>
                    </div>
                    <div class="ybt-tm-fg">
                        <label class="ybt-tm-fl"><?php _e('From', 'ybt-packer'); ?></label>
                        <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>" class="ybt-tm-fi">
                    </div>
                    <div class="ybt-tm-fg">
                        <label class="ybt-tm-fl"><?php _e('To', 'ybt-packer'); ?></label>
                        <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>" class="ybt-tm-fi">
                    </div>
                    <div class="ybt-tm-fg" style="grid-column:span 2;">
                        <label class="ybt-tm-fl"><?php _e('Search', 'ybt-packer'); ?></label>
                        <input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php _e('Tracking, username...', 'ybt-packer'); ?>" class="ybt-tm-fi ybt-auto-upper">
                    </div>
                </div>
                <div class="ybt-tm-facts" style="margin-top:20px;">
                    <button type="submit" class="ybt-btn ybt-btn-primary ybt-btn-sm"><i class="fas fa-search"></i> <?php _e('Apply', 'ybt-packer'); ?></button>
                    <a href="<?php echo admin_url('admin.php?page=ybt-manage-tracking'); ?>" class="ybt-btn ybt-btn-outline ybt-btn-sm"><i class="fas fa-times"></i> <?php _e('Clear', 'ybt-packer'); ?></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="ybt-tm-tcard">
        <div class="ybt-tm-selbar" id="sel-bar">
            <div class="ybt-tm-selinfo"><i class="fas fa-check-double" style="color:var(--ybt-primary);"></i><span class="ybt-tm-selpill" id="sel-count">0</span><span><?php _e('selected', 'ybt-packer'); ?></span></div>
            <div class="ybt-tm-selbtns">
                <button class="ybt-btn ybt-btn-sm ybt-btn-outline" id="sel-view"><i class="fas fa-eye"></i></button>
                <button class="ybt-btn ybt-btn-sm ybt-btn-outline" id="sel-clear"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div class="ybt-tm-thdr">
            <div class="ybt-tm-ttitle"><i class="fas fa-list"></i><span><?php _e('Tracking List', 'ybt-packer'); ?></span><span style="font-size:12px;color:var(--ybt-text-muted);font-weight:400;">(<?php echo number_format($total_items); ?>)</span></div>
            <div class="ybt-tm-tctrls">
                <select id="bulk-sel" class="ybt-tm-fs" style="width:auto;padding:8px 12px;font-size:12px;">
                    <option value=""><?php _e('Bulk Actions', 'ybt-packer'); ?></option>
                    <option value="assign_user"><?php _e('Assign User', 'ybt-packer'); ?></option>
                    <option value="received"><?php _e('Mark Received', 'ybt-packer'); ?></option>
                    <option value="packed"><?php _e('Mark Packed', 'ybt-packer'); ?></option>
                    <option value="completed"><?php _e('Mark Completed', 'ybt-packer'); ?></option>
                    <option value="delete"><?php _e('Delete', 'ybt-packer'); ?></option>
                </select>                    <div id="bulk-u-box" style="display:none;position:relative;">
                    <input type="text" id="bulk-uname" placeholder="<?php _e('Username', 'ybt-packer'); ?>" class="ybt-tm-fi ybt-tm-user-search-input" style="width:140px;padding:8px 12px;font-size:12px;">
                    <div class="ybt-tm-user-search-results" id="bulk-user-results"></div>
                </div>
                <button class="ybt-btn ybt-btn-sm ybt-btn-primary" id="bulk-apply"><i class="fas fa-check"></i> <?php _e('Apply', 'ybt-packer'); ?></button>
                <button class="ybt-btn ybt-btn-sm ybt-btn-gold" id="bulk-cartons"><i class="fas fa-box-open"></i> <?php _e('Cartons', 'ybt-packer'); ?></button>
            </div>
        </div>

        <?php if ($tracking_items): ?>
        <div style="overflow-x:auto;">
            <table class="ybt-tm-tbl">
                <thead><tr>
                    <th width="40" class="text-center"><input type="checkbox" id="sel-all"></th>
                    <th><a href="<?php echo esc_url(add_query_arg('sort','tracking_number')); ?>"><?php _e('Tracking', 'ybt-packer'); ?> <i class="fas fa-sort" style="font-size:9px;opacity:0.35;"></i></a></th>
                    <th><a href="<?php echo esc_url(add_query_arg('sort','username')); ?>"><?php _e('User', 'ybt-packer'); ?> <i class="fas fa-sort" style="font-size:9px;opacity:0.35;"></i></a></th>
                    <th><a href="<?php echo esc_url(add_query_arg('sort','status')); ?>"><?php _e('Status', 'ybt-packer'); ?> <i class="fas fa-sort" style="font-size:9px;opacity:0.35;"></i></a></th>
                    <th><?php _e('Count', 'ybt-packer'); ?></th>
                    <th><?php _e('Payment', 'ybt-packer'); ?></th>
                    <th><a href="<?php echo esc_url(add_query_arg('sort','date_added')); ?>"><?php _e('Date', 'ybt-packer'); ?> <i class="fas fa-sort" style="font-size:9px;opacity:0.35;"></i></a></th>
                    <th><?php _e('Images', 'ybt-packer'); ?></th>
                    <th style="text-align:right;"><?php _e('Actions', 'ybt-packer'); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($tracking_items as $item): ?>
                    <tr data-id="<?php echo esc_attr($item->id); ?>" class="ybt-preview-row ybt-context-row" data-field="tracking_number">
                        <td class="text-center"><input type="checkbox" class="ic" value="<?php echo esc_attr($item->id); ?>"></td>
                        <td>
                            <div class="ybt-tm-tn"><?php echo esc_html($item->tracking_number); ?>
                                <?php if ($item->shipping_method==='air'): ?><span class="ybt-tm-ship air">AIR</span>
                                <?php elseif ($item->shipping_method==='sea'): ?><span class="ybt-tm-ship sea">SEA</span><?php endif; ?>
                            </div>
                            <?php if ($item->cartons||$item->payment_amount): ?>
                                <div class="ybt-tm-tnmeta"><?php echo esc_html($item->cartons); ?> ctns | <?php echo esc_html($item->payment_amount.' '.$item->payment_currency); ?>
                                    <?php if (!empty($item->weight_image)): ?><a href="<?php echo esc_url($item->weight_image); ?>" target="_blank" style="color:var(--ybt-primary);text-decoration:none;"><i class="fas fa-image" style="font-size:9px;"></i></a><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><div class="ybt-tm-ucell"><div class="ybt-tm-av"><?php echo strtoupper(substr($item->username?:'?',0,1)); ?></div><span style="font-weight:500;"><?php echo esc_html($item->username?:'Anonymous'); ?></span></div></td>
                        <td><span class="ybt-tm-badge <?php echo esc_attr($item->status); ?>"><?php echo esc_html(ucwords(str_replace('_',' ',$item->status))); ?></span></td>
                        <td><input type="number" class="ybt-tm-cntin ic-input" data-id="<?php echo esc_attr($item->id); ?>" value="<?php echo esc_attr($item->item_count?:'1'); ?>" min="1" max="99"></td>
                        <td><?php if (!empty($item->payment_evidence)): ?><button class="ybt-tm-abtn view-imgs" data-imgs="<?php echo esc_attr($item->payment_evidence); ?>" style="color:var(--ybt-success);"><i class="fas fa-receipt"></i></button><?php else: ?><span style="color:var(--ybt-text-muted);font-size:11px;">—</span><?php endif; ?></td>
                        <td><span class="ybt-tm-date"><?php echo esc_html(date('M j, Y', strtotime($item->date_added))); ?></span></td>
                        <td><?php if ($item->images): $imgs=array_filter(array_map('trim',explode(',',$item->images))); ?>
                            <div class="ybt-tm-imgs">
                                <?php foreach (array_slice($imgs,0,2) as $img): ?><img src="<?php echo esc_url($img); ?>" class="ybt-tm-ithumb" data-fullscreen="<?php echo esc_js($img); ?>"><?php endforeach; ?>
                                <?php if (count($imgs)>2): ?><button class="ybt-tm-abtn view-imgs" data-imgs="<?php echo esc_attr($item->images); ?>" style="width:auto;padding:0 8px;font-size:10px;">+<?php echo count($imgs)-2; ?></button><?php endif; ?>
                            </div>
                        <?php else: ?><span style="color:var(--ybt-text-muted);font-size:11px;">—</span><?php endif; ?></td>
                        <td><div class="ybt-tm-acts">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=ybt-add-tracking&edit='.$item->id)); ?>" class="ybt-tm-abtn" title="Edit"><i class="fas fa-pen"></i></a>
                            <?php if ($item->status==='not_received'): ?><button class="ybt-tm-abtn s mv" data-id="<?php echo esc_attr($item->id); ?>" data-st="received"><i class="fas fa-inbox"></i></button>
                            <?php elseif (in_array($item->status,['received','packing_in_progress'])): ?><button class="ybt-tm-abtn s mv" data-id="<?php echo esc_attr($item->id); ?>" data-st="packed"><i class="fas fa-box"></i></button>
                            <?php elseif ($item->status==='packed'): ?><button class="ybt-tm-abtn s mv" data-id="<?php echo esc_attr($item->id); ?>" data-st="completed"><i class="fas fa-check"></i></button><?php endif; ?>
                            <button class="ybt-tm-abtn up-img" data-id="<?php echo esc_attr($item->id); ?>"><i class="fas fa-camera"></i></button>
                            <button class="ybt-tm-abtn d del" data-id="<?php echo esc_attr($item->id); ?>"><i class="fas fa-trash-alt"></i></button>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="ybt-tm-pagi">
            <?php
            $pa=array('page'=>'ybt-manage-tracking','status'=>$status_filter,'user'=>$user_filter,'shipping_method'=>$shipping_method_filter,'search'=>$search,'sort'=>$sort,'date_type'=>$date_type,'date_from'=>$date_from,'date_to'=>$date_to);
            $bu=add_query_arg($pa,admin_url('admin.php'));
            echo $current_page>1?'<a href="'.esc_url(add_query_arg('paged',$current_page-1,$bu)).'" class="ybt-tm-pg"><i class="fas fa-chevron-left"></i></a>':'<span class="ybt-tm-pg off"><i class="fas fa-chevron-left"></i></span>';
            $s=max(1,$current_page-2);$e=min($total_pages,$current_page+2);
            if($s>1){echo '<a href="'.esc_url(add_query_arg('paged',1,$bu)).'" class="ybt-tm-pg">1</a>';if($s>2)echo '<span class="ybt-tm-pg off">...</span>';}
            for($i=$s;$i<=$e;$i++){echo $i==$current_page?'<span class="ybt-tm-pg on">'.$i.'</span>':'<a href="'.esc_url(add_query_arg('paged',$i,$bu)).'" class="ybt-tm-pg">'.$i.'</a>';}
            if($e<$total_pages){if($e<$total_pages-1)echo '<span class="ybt-tm-pg off">...</span>';echo '<a href="'.esc_url(add_query_arg('paged',$total_pages,$bu)).'" class="ybt-tm-pg">'.$total_pages.'</a>';}
            echo $current_page<$total_pages?'<a href="'.esc_url(add_query_arg('paged',$current_page+1,$bu)).'" class="ybt-tm-pg"><i class="fas fa-chevron-right"></i></a>':'<span class="ybt-tm-pg off"><i class="fas fa-chevron-right"></i></span>';
            ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
            <div class="ybt-tm-empty"><i class="fas fa-search"></i><p><?php _e('No tracking numbers found.', 'ybt-packer'); ?></p></div>
        <?php endif; ?>
    </div>
</div>

<!-- Modals -->
<div id="m-upload" class="ybt-tm-ov"><div class="ybt-tm-md">
    <div class="ybt-tm-mdh"><h3 class="ybt-tm-mdt"><?php _e('Upload Images', 'ybt-packer'); ?></h3><button class="ybt-tm-mdx cm"><i class="fas fa-times"></i></button></div>
    <div class="ybt-tm-mdb"><form id="f-upload" enctype="multipart/form-data"><input type="hidden" id="up-tid"><label><?php _e('Select', 'ybt-packer'); ?></label><input type="file" id="up-files" multiple accept="image/*"></form></div>
    <div class="ybt-tm-mdf"><button class="ybt-btn ybt-btn-outline ybt-btn-sm cm"><?php _e('Cancel', 'ybt-packer'); ?></button><button type="submit" form="f-upload" class="ybt-btn ybt-btn-primary ybt-btn-sm"><?php _e('Upload', 'ybt-packer'); ?></button></div>
</div></div>
<div id="m-viewer" class="ybt-tm-ov"><div class="ybt-tm-md" style="max-width:700px;">
    <div class="ybt-tm-mdh"><h3 class="ybt-tm-mdt"><i class="fas fa-images"></i> <?php _e('Images', 'ybt-packer'); ?></h3><button class="ybt-tm-mdx cm"><i class="fas fa-times"></i></button></div>
    <div class="ybt-tm-mdb" style="max-height:60vh;overflow-y:auto;"><div id="gallery" style="text-align:center;"></div></div>
    <div class="ybt-tm-mdf"><button class="ybt-btn ybt-btn-outline ybt-btn-sm cm"><?php _e('Close', 'ybt-packer'); ?></button></div>
</div></div>
<div id="m-edit-img" class="ybt-tm-ov"><div class="ybt-tm-md">
    <div class="ybt-tm-mdh"><h3 class="ybt-tm-mdt"><?php _e('Replace Image', 'ybt-packer'); ?></h3><button class="ybt-tm-mdx cm"><i class="fas fa-times"></i></button></div>
    <div class="ybt-tm-mdb"><form id="f-edit-img"><input type="hidden" id="ei-tid"><input type="hidden" id="ei-old"><div style="text-align:center;margin-bottom:14px;"><img id="ei-preview" style="max-width:200px;border-radius:12px;border:1px solid var(--ybt-border);"></div><label><?php _e('New Image', 'ybt-packer'); ?></label><input type="file" id="ei-new" accept="image/*" required></form></div>
    <div class="ybt-tm-mdf"><button class="ybt-btn ybt-btn-outline ybt-btn-sm cm"><?php _e('Cancel', 'ybt-packer'); ?></button><button type="submit" form="f-edit-img" class="ybt-btn ybt-btn-primary ybt-btn-sm"><?php _e('Replace', 'ybt-packer'); ?></button></div>
</div></div>
<div id="m-cartons" class="ybt-tm-ov"><div class="ybt-tm-md">
    <div class="ybt-tm-mdh"><h3 class="ybt-tm-mdt"><?php _e('Attach Cartons', 'ybt-packer'); ?></h3><button class="ybt-tm-mdx cm"><i class="fas fa-times"></i></button></div>
    <div class="ybt-tm-mdb">
        <div class="ybt-tm-mdinfo"><?php _e('Selected', 'ybt-packer'); ?> <strong id="ac-count">0</strong></div>
        <form id="f-cartons" enctype="multipart/form-data"><input type="hidden" id="ac-ids">
            <label><?php _e('Cartons', 'ybt-packer'); ?></label><input type="number" id="ac-n" min="1" max="50" value="1" required>
            <label><?php _e('Weight (KG)', 'ybt-packer'); ?></label><input type="number" id="ac-w" min="0.1" step="0.1" required>
            <label><?php _e('Payment', 'ybt-packer'); ?></label><input type="number" id="ac-p" min="0.01" step="0.01" required>
            <label><?php _e('Currency', 'ybt-packer'); ?></label><select id="ac-c" required><option value="CNY">CNY</option><option value="NGN">NGN</option></select>
        </form>
    </div>
    <div class="ybt-tm-mdf"><button class="ybt-btn ybt-btn-outline ybt-btn-sm cm"><?php _e('Cancel', 'ybt-packer'); ?></button><button type="submit" form="f-cartons" class="ybt-btn ybt-btn-primary ybt-btn-sm"><?php _e('Save', 'ybt-packer'); ?></button></div>
</div></div>
<div id="m-selected" class="ybt-tm-ov"><div class="ybt-tm-md" style="max-width:600px;">
    <div class="ybt-tm-mdh"><h3 class="ybt-tm-mdt"><i class="fas fa-check-double"></i> <?php _e('Selected', 'ybt-packer'); ?></h3><button class="ybt-tm-mdx cm"><i class="fas fa-times"></i></button></div>
    <div class="ybt-tm-mdb" style="max-height:400px;overflow-y:auto;"><div id="sel-list"></div></div>
    <div class="ybt-tm-mdf"><button class="ybt-btn ybt-btn-outline ybt-btn-sm cm"><?php _e('Close', 'ybt-packer'); ?></button></div>
</div></div>



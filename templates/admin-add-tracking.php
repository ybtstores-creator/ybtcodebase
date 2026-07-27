<?php
if (!defined('ABSPATH')) exit;

/**
 * Admin Add Tracking Template
 * Modernized with Glassmorphism and specialized for high-volume entry.
 */

if (!current_user_can('manage_options')) {
    wp_die(__('Insufficient permissions', 'ybt-packer'));
}

global $wpdb;

// Fetch all users for dropdown attribution
$all_wp_users = get_users(array('fields' => array('ID', 'user_login', 'display_name')));
foreach ($all_wp_users as $user) {
    $user->custom_id = get_user_meta($user->ID, 'ybt_custom_user_id', true) ?: '';
}

// Enqueue Enhanced CSS

// Edit Mode Logic
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_item = null;
if ($edit_id) {
    $edit_item = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ybt_tracking WHERE id = %d", $edit_id));
}
$is_edit = ($edit_id && $edit_item);
?>

<div class="wrap ybt-admin-wrapper animate-up">
    <div class="ybt-hero-header">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="wp-heading-inline mb-0">
                <i class="fas <?php echo esc_attr($is_edit ? 'fa-edit' : 'fa-plus-circle'); ?> me-2"></i>
                <?php echo esc_html($is_edit ? 'Edit Shipment Entry' : 'Register New Shipments'); ?>
            </h1>
            <?php if ($is_edit): ?>
                <a href="<?php echo admin_url('admin.php?page=ybt-add-tracking'); ?>" class="btn btn-glass-light rounded-pill px-4">
                    <i class="fas fa-plus me-1"></i> Switch to New Entry
                </a>
            <?php else: ?>
                <div class="badge bg-glass-light rounded-pill px-4 py-2">
                    Admin Entry Portal
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- SINGLE ENTRY/EDIT CARD -->
        <div class="col-12 col-xl-5">
            <div class="ybt-glass-card p-4 h-100">
                <div class="d-flex align-items-center mb-4 pb-2 border-bottom">
                    <div class="ybt-card-icon ybt-card-icon-primary rounded-circle p-2 me-3">
                        <i class="fas <?php echo esc_attr($is_edit ? 'fa-pen' : 'fa-barcode'); ?>"></i>
                    </div>
                    <h3 class="h5 mb-0 fw-bold"><?php echo esc_html($is_edit ? 'Edit Shipment Details' : 'Single Entry'); ?></h3>
                </div>

                <form id="admin-add-single-form" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('ybt_admin_nonce')); ?>">
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="tracking_id" value="<?php echo esc_attr($edit_id); ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Tracking Number</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-hashtag text-muted"></i></span>
                            <input type="text" name="tracking_number" required
                                   value="<?php echo $is_edit ? esc_attr($edit_item->tracking_number) : ''; ?>"
                                   placeholder="Paste or scan tracking number" class="form-control border-start-0 ps-0 ybt-autocomplete-tracking ybt-auto-upper" autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Assign User (Optional)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                            <input type="text" name="username" list="user-list-single"
                                   value="<?php echo $is_edit ? esc_attr($edit_item->username) : ''; ?>"
                                   placeholder="Type name or Custom ID" class="form-control border-start-0 ps-0 ybt-auto-user">
                            <datalist id="user-list-single">
                                <?php foreach ($all_wp_users as $u): ?>
                                    <option value="<?php echo esc_attr($u->user_login); ?>"><?php echo esc_html($u->display_name . ($u->custom_id ? ' [' . $u->custom_id . ']' : '')); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-text small opacity-75">Leave empty to register as Anonymous/Unclaimed.</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Items Count</label>
                            <input type="number" name="item_count"
                                   value="<?php echo $is_edit ? esc_attr($edit_item->item_count ?: 1) : '1'; ?>"
                                   min="1" class="form-control form-control-lg">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Method</label>
                            <select name="shipping_method" class="form-select form-select-lg">
                                <option value="sea" <?php if($is_edit) selected($edit_item->shipping_method, 'sea'); ?>>Sea Freight</option>
                                <option value="air" <?php if($is_edit) selected($edit_item->shipping_method, 'air'); ?>>Air Freight</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">
                            <?php echo $is_edit ? 'Add More Images' : 'Parcel Images (Scale/Package)'; ?>
                        </label>
                        <input type="file" name="tracking_images[]" multiple accept="image/*" class="form-control">
                        <?php if ($is_edit && $edit_item->images): ?>
                            <div class="mt-2 small text-muted">Currently has images. Adding more will append to existing gallery.</div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-ybt-primary btn-lg w-100 py-3 shadow-sm rounded-3">
                        <i class="fas fa-save me-2"></i> <?php echo $is_edit ? 'Update Shipment' : 'Register Shipment'; ?>
                    </button>
                    <div id="single-add-status" class="mt-3"></div>
                </form>
            </div>
        </div>

        <!-- BULK ENTRY CARD (Shown only when NOT editing) -->
        <div class="col-12 col-xl-7" <?php if ($is_edit) echo 'style="opacity: 0.5; pointer-events: none;"'; ?>>
            <div class="ybt-glass-card p-4 h-100">
                <div class="d-flex align-items-center mb-4 pb-2 border-bottom">
                    <div class="ybt-card-icon ybt-card-icon-success rounded-circle p-2 me-3">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h3 class="h5 mb-0 fw-bold">Batch Processing</h3>
                </div>

                <form id="admin-add-bulk-form" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Tracking List</label>
                        <textarea name="tracking_numbers" rows="8" class="form-control p-3 bg-light" placeholder="Paste tracking numbers here...&#10;One per line." <?php if ($is_edit) echo 'disabled'; ?>></textarea>
                        <div class="form-text mt-2"><i class="fas fa-info-circle me-1"></i> Use this for high-volume intake of arrived shipments.</div>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Batch Method</label>
                            <select name="shipping_method" class="form-select" <?php if ($is_edit) echo 'disabled'; ?>>
                                <option value="sea">Sea Freight</option>
                                <option value="air">Air Freight</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted text-uppercase letter-spacing-1">Assign Batch To</label>
                            <input type="text" name="username" list="user-list-bulk" placeholder="Select user" class="form-control" <?php if ($is_edit) echo 'disabled'; ?>>
                            <datalist id="user-list-bulk">
                                <?php foreach ($all_wp_users as $u): ?>
                                    <option value="<?php echo esc_attr($u->user_login); ?>"><?php echo esc_html($u->display_name); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-ybt-success btn-lg w-100 py-2 shadow-sm rounded-3">
                                <i class="fas fa-file-import me-2"></i> Process Batch
                            </button>
                        </div>
                    </div>
                    <div id="bulk-add-status" class="mt-3"></div>
                </form>

                <div class="ybt-glass-tip mt-4 p-3 rounded-3">
                   <div class="d-flex align-items-center text-muted small">
                       <i class="fas fa-lightbulb me-2 text-warning"></i>
                       <span>Pro Tip: You can scan barcodes directly into the Daily Shipment Intake field for rapid processing.</span>
                   </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENTLY ADDED SECTION -->
    <div class="ybt-glass-card p-4 mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="h5 mb-0 fw-bold"><i class="fas fa-history text-muted me-2"></i> Daily Reception Log</h3>
            <button id="refresh-recent" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="fas fa-sync-alt me-1"></i> Refresh
            </button>
        </div>

        <div id="recent-additions-container">
            <div class="text-center py-5">
                <div class="spinner-border text-primary opacity-50" role="status"></div>
                <p class="mt-2 text-muted">Syncing logs...</p>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-add-tracking.js and enqueued via wp_enqueue_script -->

<style>
.ybt-hero-header {
    background: var(--ybt-gradient-header);
    border-radius: var(--ybt-radius-lg);
    padding: var(--ybt-space-7) var(--ybt-space-8);
    margin-bottom: var(--ybt-space-6);
    color: var(--ybt-text-inverse);
    box-shadow: var(--ybt-shadow-primary);
}
.ybt-hero-header h1 {
    color: var(--ybt-text-inverse);
    font-size: 2rem;
    font-weight: 800;
    margin: 0;
}
.ybt-hero-header .btn-glass-light {
    background: var(--ybt-glass-bg-light);
    border: 1px solid var(--ybt-glass-border);
    color: var(--ybt-text-inverse);
    backdrop-filter: blur(10px);
}
.ybt-hero-header .btn-glass-light:hover {
    background: rgba(255, 255, 255, 0.35);
    color: var(--ybt-text-inverse);
}
.ybt-hero-header .badge.bg-glass-light {
    background: var(--ybt-glass-bg-light) !important;
    border: 1px solid var(--ybt-glass-border);
    color: var(--ybt-text-inverse);
    backdrop-filter: blur(10px);
    font-weight: 600;
}
.ybt-glass-card {
    background: var(--ybt-glass-bg);
    border: 1px solid var(--ybt-glass-border-strong);
    border-radius: var(--ybt-radius-lg);
    backdrop-filter: var(--ybt-glass-blur);
    -webkit-backdrop-filter: var(--ybt-glass-blur);
    box-shadow: var(--ybt-shadow-glass);
    transition: var(--ybt-transition);
}
.ybt-glass-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--ybt-shadow-glass-lg);
}
.ybt-card-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ybt-card-icon-primary {
    background: var(--ybt-primary-muted);
    color: var(--ybt-primary);
}
.ybt-card-icon-success {
    background: rgba(16, 185, 129, 0.15);
    color: var(--ybt-success);
}
.ybt-glass-tip {
    background: var(--ybt-warning-subtle);
    border: 1px solid var(--ybt-gold-light);
}
.ybt-admin-wrapper .btn-ybt-primary {
    background: var(--ybt-gradient-header);
    border: none;
    color: var(--ybt-text-inverse);
    font-weight: 600;
}
.ybt-admin-wrapper .btn-ybt-primary:hover {
    background: var(--ybt-gradient-primary);
    color: var(--ybt-text-inverse);
}
.ybt-admin-wrapper .btn-ybt-success {
    background: var(--ybt-gradient-success);
    border: none;
    color: var(--ybt-text-inverse);
    font-weight: 600;
}
.ybt-admin-wrapper .btn-ybt-success:hover {
    background: linear-gradient(135deg, var(--ybt-primary-dark), var(--ybt-success));
    color: var(--ybt-text-inverse);
}
.ybt-admin-wrapper .form-control, .ybt-admin-wrapper .form-select {
    border: 1px solid var(--ybt-border);
    border-radius: var(--ybt-radius-sm);
    transition: var(--ybt-transition);
}
.ybt-admin-wrapper .form-control:focus, .ybt-admin-wrapper .form-select:focus {
    border-color: var(--ybt-border-focus);
    box-shadow: 0 0 0 3px var(--ybt-primary-muted);
}
.ybt-admin-wrapper .input-group-text {
    background: var(--ybt-bg-hover);
    border: 1px solid var(--ybt-border);
    border-radius: var(--ybt-radius-sm) 0 0 var(--ybt-radius-sm);
    backdrop-filter: blur(4px);
}
.letter-spacing-1 { letter-spacing: 0.5px; }
.animate-up { animation: fadeInUp 0.4s ease-out; }
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
#recent-additions-container table { border-collapse: separate; border-spacing: 0; }
#recent-additions-container th { padding: var(--ybt-space-3); }
#recent-additions-container td { padding: var(--ybt-space-3); border-top: 1px solid var(--ybt-border-light); }
</style>
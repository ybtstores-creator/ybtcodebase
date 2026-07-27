<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

global $wpdb;

// Get users with payment evidence
$users_with_payments = $wpdb->get_results("
    SELECT DISTINCT bp.user_id, u.display_name, u.user_login, u.user_email
    FROM {$wpdb->prefix}ybt_batch_payments bp
    LEFT JOIN {$wpdb->users} u ON bp.user_id = u.ID
    ORDER BY bp.date_uploaded DESC
");
?>

<div class="wrap ybt-admin-wrapper" style="margin-top: 0; padding: 0;">

    <!-- Glassmorphism Hero Header -->
    <div class="ybt-payment-hero">
        <div class="ybt-hero-content">
            <div class="ybt-hero-left">
                <h1><i class="fas fa-receipt"></i> <?php _e('Payment Evidence', 'ybt-packer'); ?></h1>
                <p><?php _e('Review and manage uploaded payment proofs', 'ybt-packer'); ?></p>
            </div>
            <div class="ybt-hero-right">
                <div class="ybt-hero-stat">
                    <span class="ybt-hero-stat-value"><?php echo count($users_with_payments); ?></span>
                    <span class="ybt-hero-stat-label"><?php _e('Users Pending', 'ybt-packer'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="ybt-admin-container" style="padding: 28px 32px;">
        <?php if ($users_with_payments): ?>
            <div class="glass-card">
                 <div class="info-card-header">
                     <span><i class="fas fa-users me-2" style="color: var(--ybt-primary);"></i><?php _e('Users with New Payments', 'ybt-packer'); ?></span>
                 </div>
                 <div class="info-card-body p-0">
                     <?php foreach ($users_with_payments as $user):
                         $user_payments = $wpdb->get_results($wpdb->prepare("
                             SELECT bp.*,
                                    COUNT(DISTINCT t.id) as item_count,
                                    GROUP_CONCAT(DISTINCT t.tracking_number SEPARATOR ', ') as tracking_numbers
                             FROM {$wpdb->prefix}ybt_batch_payments bp
                             LEFT JOIN {$wpdb->prefix}ybt_tracking t ON bp.batch_id = t.batch_id AND bp.user_id = t.user_id
                             WHERE bp.user_id = %d
                             GROUP BY bp.id
                             ORDER BY bp.date_uploaded DESC
                         ", $user->user_id));
                     ?>

                     <div class="p-3 border-bottom">
                          <div class="d-flex justify-content-between align-items-center mb-3">
                              <div>
                                  <h3 class="m-0" style="font-size: 1.1rem; color: var(--ybt-text-primary);">👤 <?php echo esc_html($user->display_name); ?> <span class="small" style="color: var(--ybt-text-muted);">(<?php echo esc_html($user->user_login); ?>)</span></h3>
                                  <small style="color: var(--ybt-text-muted);"><?php echo esc_html($user->user_email); ?></small>
                              </div>
                              <span class="badge-glass"><?php echo count($user_payments); ?> payment(s)</span>
                          </div>

                          <table class="table admin-table mb-0" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Batch ID</th>
                                    <th>Items / Tracking</th>
                                    <th>Cartons</th>
                                    <th>Uploaded</th>
                                    <th class="text-end">Proof</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_payments as $evidence):
                                    $cartons = $wpdb->get_results($wpdb->prepare(
                                        "SELECT * FROM {$wpdb->prefix}ybt_cartons WHERE batch_id = %s ORDER BY carton_number",
                                        $evidence->batch_id
                                    ));
                                ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($evidence->batch_id); ?></strong></td>
                                        <td>
                                            <div><?php echo $evidence->item_count; ?> items</div>
                                            <small class="d-block text-truncate" style="max-width: 250px; color: var(--ybt-text-muted);" title="<?php echo esc_attr($evidence->tracking_numbers); ?>">
                                                <?php echo esc_html($evidence->tracking_numbers); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($cartons): ?>
                                                <button class="button button-small button-secondary mb-1" data-action="toggle-cartons" data-id="<?php echo $evidence->id; ?>">
                                                    📦 <?php echo count($cartons); ?> Cartons
                                                </button>
                                                <div id="cartons-<?php echo $evidence->id; ?>" style="display:none; padding: 10px; background: var(--ybt-bg-hover); border-radius: 6px; margin-top: 5px;">
                                                    <div style="display:flex; flex-wrap:wrap; gap:10px;">
                                                    <?php foreach ($cartons as $carton): ?>
                                                        <div class="text-center p-2 border rounded" style="background: var(--ybt-bg-elevated);">
                                                            <?php if ($carton->images): ?>
                                                                <img src="<?php echo esc_url($carton->images); ?>"
                                                                     style="width:50px; height:50px; object-fit:cover; border-radius:4px; cursor:pointer; border: 1px solid var(--ybt-border); display:block; margin:0 auto 5px;"
                                                                     data-action="open-fullscreen" data-src="<?php echo esc_js($carton->images); ?>">
                                                            <?php endif; ?>
                                                            <small class="d-block w-100 fw-bold">#<?php echo $carton->carton_number; ?></small>
                                                            <small style="color: var(--ybt-text-muted);"><?php echo $carton->weight_kg; ?>kg</small>
                                                        </div>
                                                    <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span style="color: var(--ybt-text-muted);">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small" style="color: var(--ybt-text-muted);">
                                            <?php echo date('M j, Y H:i', strtotime($evidence->date_uploaded)); ?>
                                        </td>
                                        <td class="text-end">
                                            <?php
                                            $ext = strtolower(pathinfo($evidence->payment_evidence, PATHINFO_EXTENSION));
                                            $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                            ?>
                                            <div class="d-flex justify-content-end gap-2 align-items-center">
                                                <?php if ($is_img): ?>
                                                    <img src="<?php echo esc_url($evidence->payment_evidence); ?>"
                                                         style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid var(--ybt-border); cursor: pointer;"
                                                         data-action="show-payment" data-src="<?php echo esc_js($evidence->payment_evidence); ?>">

                                                    <button class="button button-small" data-action="show-payment" data-src="<?php echo esc_js($evidence->payment_evidence); ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <a href="<?php echo esc_url($evidence->payment_evidence); ?>" target="_blank" class="button button-small button-secondary">
                                                        <i class="fas fa-file-alt"></i> View
                                                    </a>
                                                <?php endif; ?>

                                                <a href="<?php echo esc_url($evidence->payment_evidence); ?>" download class="button button-small" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                         </table>
                    </div>
                    <?php endforeach; ?>
                 </div>
            </div>
        <?php else: ?>
            <div class="glass-card text-center p-5">
                <i class="fas fa-check-circle fa-4x mb-3" style="color: var(--ybt-text-muted); opacity: 0.25;"></i>
                <h3 style="color: var(--ybt-text-muted);"><?php _e('No Payment Proofs Pending', 'ybt-packer'); ?></h3>
                <p style="color: var(--ybt-text-muted);"><?php _e('Good job! All uploaded payments have been processed.', 'ybt-packer'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal -->
<div id="payment-viewer-modal" class="ybt-modal-overlay">
    <div class="ybt-modal-content" style="max-width: 600px;">
        <h3 style="margin-top:0; color: var(--ybt-text-primary);">💳 <?php _e('Evidence Preview', 'ybt-packer'); ?></h3>
        <div id="payment-preview-container" class="text-center p-3" style="background: var(--ybt-bg-hover); border-radius: var(--ybt-radius); margin-bottom: 16px;"></div>
        <div class="ybt-modal-actions">
            <button type="button" class="button close-modal"><?php _e('Close', 'ybt-packer'); ?></button>
        </div>
    </div>
</div>

<style>
/* Payment Evidence Hero Header — Glassmorphism */
.ybt-payment-hero {
    background: var(--ybt-gradient-hero);
    color: var(--ybt-text-inverse);
    padding: var(--ybt-space-10) var(--ybt-space-8);
    margin: 0;
    position: relative;
    overflow: hidden;
    border-radius: 0 0 var(--ybt-radius-2xl) var(--ybt-radius-2xl);
}
.ybt-payment-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: rgba(255,255,255,0.04);
    border-radius: 50%;
}
.ybt-payment-hero::after {
    content: '';
    position: absolute;
    bottom: -60%;
    left: 10%;
    width: 400px;
    height: 400px;
    background: rgba(255,255,255,0.03);
    border-radius: 50%;
}
.ybt-payment-hero .ybt-hero-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
    max-width: 1200px;
    margin: 0 auto;
}
.ybt-payment-hero .ybt-hero-left h1 {
    font-size: 30px;
    font-weight: 700;
    margin: 0 0 6px;
    letter-spacing: -0.025em;
}
.ybt-payment-hero .ybt-hero-left p {
    margin: 0;
    opacity: 0.8;
    font-size: 15px;
}
.ybt-payment-hero .ybt-hero-right {
    display: flex;
    gap: var(--ybt-space-9);
}
.ybt-payment-hero .ybt-hero-stat {
    text-align: center;
}
.ybt-payment-hero .ybt-hero-stat-value {
    display: block;
    font-size: 36px;
    font-weight: 700;
    line-height: 1.2;
}
.ybt-payment-hero .ybt-hero-stat-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    opacity: 0.75;
}

.ybt-modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(3px); }
.ybt-modal-content { background: var(--ybt-glass-bg-heavy, #fff); padding: 25px; border-radius: var(--ybt-radius-lg, 12px); width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3); border: 1px solid var(--ybt-glass-border-strong, rgba(255,255,255,0.4)); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); }
.ybt-modal-actions { display: flex; justify-content: flex-end; gap: 10px; }

@media (max-width: 768px) {
    .ybt-payment-hero .ybt-hero-content {
        flex-direction: column;
        gap: 24px;
        text-align: center;
    }
    .ybt-payment-hero .ybt-hero-right { justify-content: center; }
    .ybt-payment-hero { padding: var(--ybt-space-7) var(--ybt-space-5); }
    .ybt-admin-container { padding: var(--ybt-space-4) !important; }
}
</style>

<!-- JS extracted to admin-page-payment-evidence.js and enqueued via wp_enqueue_script -->

<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) wp_die('Unauthorized');

global $wpdb;
$table_name = $wpdb->prefix . 'ybt_payment_settings';
$settings = $wpdb->get_row("SELECT * FROM $table_name WHERE is_active = 1 ORDER BY date_created DESC LIMIT 1");
?>
<div class="wrap ybt-admin-wrapper">
    <div class="ybt-glass-hero" style="background: linear-gradient(135deg, #0B7A70 0%, #0891B2 100%); border-radius: 16px; padding: 2.5rem 2rem; margin-bottom: 2rem; position: relative; overflow: hidden; backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.18); box-shadow: 0 8px 32px rgba(13,148,136,0.25);">
        <div style="position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.08); border-radius: 50%;"></div>
        <div style="position: absolute; bottom: -40px; left: 30%; width: 180px; height: 180px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
        <div style="position: relative; z-index: 1; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.15); backdrop-filter: blur(8px); border-radius: 14px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.2);">
                <i class="fas fa-credit-card" style="font-size: 1.5rem; color: #fff;"></i>
            </div>
            <div>
                <h1 style="margin: 0; font-size: 1.75rem; font-weight: 700; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.1);"><?php _e('Payment Settings', 'ybt-packer'); ?></h1>
                <p style="margin: 4px 0 0; font-size: 0.9rem; color: rgba(255,255,255,0.8);"><?php _e('Manage your company receiving account details', 'ybt-packer'); ?></p>
            </div>
        </div>
    </div>

    <div class="ybt-admin-container" style="max-width: 800px;">
        <div class="glass-card">
            <div class="info-card-header" style="background: rgba(255,255,255,0.6); backdrop-filter: blur(8px); border-bottom: 1px solid rgba(13,148,136,0.12); padding: 1rem 1.25rem;">
                <span style="font-weight: 600; color: var(--text-main, #1e293b);"><i class="fas fa-credit-card me-2" style="color: var(--brand-primary, #0B7A70);"></i>Company Receiving Account</span>
            </div>
            <div class="info-card-body p-4">
                <form id="ybt-payment-form" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-bold small" style="color: var(--text-main, #1e293b); margin-bottom: 6px;">Bank Name</label>
                        <input type="text" name="bank_name" class="form-control" value="<?php echo $settings ? esc_attr($settings->bank_name) : ''; ?>" placeholder="e.g. United Bank for Africa (UBA)">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small" style="color: var(--text-main, #1e293b); margin-bottom: 6px;">Account Display Name</label>
                        <input type="text" name="account_name" class="form-control" value="<?php echo $settings ? esc_attr($settings->account_name) : ''; ?>" placeholder="e.g. YBT Solutions Ltd">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small" style="color: var(--text-main, #1e293b); margin-bottom: 6px;">Account Number</label>
                        <input type="text" name="account_number" class="form-control" value="<?php echo $settings ? esc_attr($settings->account_number) : ''; ?>" placeholder="e.g. 2100998877">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small" style="color: var(--text-main, #1e293b); margin-bottom: 6px;">Payment QR Code (Optional)</label>
                        <div style="padding: 1rem; border-radius: 10px; background: rgba(13,148,136,0.04); border: 1px solid rgba(13,148,136,0.1); backdrop-filter: blur(6px);">
                            <?php if($settings && $settings->qr_code_image): ?>
                                <div class="mb-3">
                                    <p class="small mb-2" style="color: var(--text-muted, #64748b);">Current QR Code:</p>
                                    <img src="<?php echo esc_url($settings->qr_code_image); ?>" style="max-width:200px; border-radius: 10px; border: 1px solid rgba(13,148,136,0.12); box-shadow: 0 4px 12px rgba(0,0,0,0.06); background: rgba(255,255,255,0.7); padding: 8px; backdrop-filter: blur(4px);">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="qr_code" accept="image/*" class="form-control">
                            <p class="description mt-2" style="color: var(--text-muted, #64748b);">Upload a QR code (e.g. WeChat, Alipay, or Bank Transfer QR) to help users pay faster.</p>
                        </div>
                    </div>

                    <hr style="border: none; border-top: 1px solid rgba(13,148,136,0.1); margin: 1.5rem 0;">

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="button button-primary button-large px-4" id="save-payment-btn" style="background: linear-gradient(135deg, #0B7A70, #0891B2); border: none; border-radius: 8px; padding: 10px 28px; font-weight: 600; box-shadow: 0 4px 14px rgba(11,122,112,0.3); transition: all 0.2s ease;">
                            <i class="fas fa-save me-2"></i> Save Payment Details
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="glass-card mt-4" style="border-left: 4px solid var(--brand-primary, #0B7A70);">
            <div class="info-card-body p-3 small" style="color: var(--text-muted, #64748b);">
                <i class="fas fa-info-circle me-1" style="color: var(--brand-primary, #0B7A70);"></i> These details are shown to users in the <strong>Mobile App</strong> and on the <strong>User Dashboard</strong> when they request shipping.
            </div>
        </div>
    </div>
</div>

<style>
.ybt-admin-wrapper .form-control {
    border: 1px solid rgba(13,148,136,0.18);
    border-radius: 8px;
    padding: 10px 15px;
    width: 100%;
    background: rgba(255,255,255,0.6);
    backdrop-filter: blur(6px);
    transition: border-color 0.2s, box-shadow 0.2s;
}
.ybt-admin-wrapper .form-control:focus {
    border-color: var(--brand-primary, #0B7A70);
    box-shadow: 0 0 0 3px rgba(13,148,136,0.12);
    background: rgba(255,255,255,0.8);
}
.ybt-admin-wrapper .form-control::placeholder {
    color: var(--text-muted, #94a3b8);
}
.ybt-admin-wrapper #save-payment-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(13,148,136,0.35);
}
.ybt-admin-wrapper #save-payment-btn:active {
    transform: translateY(0);
}
</style>

<!-- JS extracted to admin-page-payment-settings.js and enqueued via wp_enqueue_script -->

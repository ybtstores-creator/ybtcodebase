<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) { echo '<div class="alert alert-warning">Please login.</div>'; return; }

$current_user = wp_get_current_user();
$user_id = get_current_user_id();
$custom_id = get_user_meta($user_id, 'ybt_custom_user_id', true) ?: 'Pending';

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

<a href="#profile-form" class="ybt-skip-link">Skip to profile form</a>
<main id="main-content">
<div class="ybt-dashboard-wrapper animate-up">
    <div class="container py-4">

        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="glass-card">
                    <div class="info-card-header bg-white border-bottom p-3">
                        <h5 class="mb-0 text-dark fw-bold"><i class="fas fa-user-circle me-2 text-primary"></i>My Account Profile</h5>
                    </div>
                    <div class="info-card-body p-4">
                        <div class="row mb-4 align-items-center">
                            <div class="col-auto">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 80px; height: 80px; font-size: 2rem; font-weight:bold;">
                                    <?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?>
                                </div>
                            </div>
                            <div class="col">
                                <h3 class="mb-1 fw-bold"><?php echo esc_html($current_user->display_name); ?></h3>
                                <p class="text-muted mb-0"><?php echo esc_html($current_user->user_email); ?></p>
                                <span class="badge bg-success bg-opacity-10 text-success mt-2 rounded-pill px-3" style="border: 1px solid rgba(25, 135, 84, 0.1);">Active Member</span>
                            </div>
                        </div>

                        <hr class="text-muted opacity-25">

                        <form id="profileUpdateForm" class="mt-4">
                            <div class="mb-3 row">
                                <label class="col-sm-3 col-form-label fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">YBT ID</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext fw-bold text-primary fs-5" value="<?php echo esc_attr($custom_id); ?>" aria-readonly="true">
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label class="col-sm-3 col-form-label fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">Username</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext" value="<?php echo esc_attr($current_user->user_login); ?>" aria-readonly="true">
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label class="col-sm-3 col-form-label fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">Email Address</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext" value="<?php echo esc_attr($current_user->user_email); ?>" aria-readonly="true">
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label for="mobile_number" class="col-sm-3 col-form-label fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">Mobile Number</label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="text" name="mobile_number" id="mobile_number" class="form-control" value="<?php echo esc_attr(get_user_meta($user_id, 'ybt_mobile_number', true) ?: ''); ?>" placeholder="Enter mobile number" autocomplete="tel" inputmode="tel">
                                        <button class="btn btn-primary" type="submit" id="saveProfileBtn">Save Changes</button>
                                    </div>
                                    <div id="profile-message" class="mt-2 small" style="display:none;" aria-live="polite"></div>
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label class="col-sm-3 col-form-label fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">Member Since</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext" value="<?php echo date('F j, Y', strtotime($current_user->user_registered)); ?>" aria-readonly="true">
                                </div>
                            </div>
                        </form>

                        <div class="mt-5 pt-4 border-top d-flex justify-content-between flex-wrap gap-3">
                             <a href="<?php echo home_url('/dashboard/'); ?>" class="btn btn-outline-secondary rounded-pill px-4">
                                 <i class="fas fa-arrow-left me-2"></i>Dashboard
                             </a>
                             <div class="d-flex gap-2">
                                 <a href="<?php echo home_url('/reset-password/'); ?>" class="btn btn-warning text-white rounded-pill px-4">
                                     <i class="fas fa-key me-2"></i>Reset Password
                                 </a>
                                 <a href="<?php echo wp_logout_url(home_url()); ?>" class="btn btn-danger rounded-pill px-4">
                                     <i class="fas fa-sign-out-alt me-2"></i>Logout
                                 </a>
                             </div>
                        </div>

                        <script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
                        // DOM Safety: ybt_ajax fallback for caching
                        var ybtNonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.nonce) ? ybt_ajax.nonce : '<?php echo esc_js(wp_create_nonce('ybt_nonce')); ?>';
                        var ybtAjaxUrl = (typeof ybt_ajax !== 'undefined' && ybt_ajax.ajax_url) ? ybt_ajax.ajax_url : '<?php echo admin_url('admin-ajax.php'); ?>';

                        document.addEventListener('DOMContentLoaded', function() {
                            const profileForm = document.getElementById('profileUpdateForm');
                            const saveBtn = document.getElementById('saveProfileBtn');
                            const messageEl = document.getElementById('profile-message');

                            if (profileForm) {
                                profileForm.addEventListener('submit', function(e) {
                                    e.preventDefault();

                                    const mobileNumber = document.getElementById('mobile_number').value.trim();

                                    saveBtn.disabled = true;
                                    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
                                    messageEl.style.display = 'none';

                                    const fd = new FormData();
                                    fd.append('action', 'ybt_update_profile');
                                    fd.append('nonce', ybtNonce);
                                    fd.append('mobile_number', mobileNumber);

                                    fetch(ybtAjaxUrl, {
                                        method: 'POST',
                                        body: fd
                                    })
                                    .then(res => res.json())
                                    .then(response => {
                                        if (response.success) {
                                            messageEl.className = 'mt-2 small text-success animate-up';
                                            messageEl.innerHTML = '<i class="fas fa-check-circle me-1"></i>' + response.data;
                                        } else {
                                            messageEl.className = 'mt-2 small text-danger animate-up';
                                            messageEl.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i>' + (response.data || 'Error updating profile');
                                        }
                                        messageEl.style.display = 'block';
                                    })
                                    .catch(err => {
                                        messageEl.className = 'mt-2 small text-danger animate-up';
                                        messageEl.textContent = 'Network error. Please try again.';
                                        messageEl.style.display = 'block';
                                    })
                                    .finally(() => {
                                        saveBtn.disabled = false;
                                        saveBtn.textContent = 'Save Changes';
                                    });
                                });
                            }
                        });
                        </script>
                    </div> <!-- .info-card-body -->
                </div> <!-- .glass-card -->
            </div> <!-- .col -->
        </div> <!-- .row -->
    </div> <!-- .container -->
</div> <!-- .ybt-dashboard-wrapper -->
</main>

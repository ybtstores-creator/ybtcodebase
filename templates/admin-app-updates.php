<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// Current saved values
$current_version  = get_option('ybt_app_latest_version', '');
$current_url      = get_option('ybt_app_download_url', '');
$current_msg      = get_option('ybt_app_update_message', '');
$update_enabled   = get_option('ybt_app_update_enabled', 0);
$upload_dir        = wp_upload_dir();
$apk_dir           = $upload_dir['basedir'] . '/ybt-app/';
$apk_files         = glob($apk_dir . '*.apk') ?: [];
$apk_base_url      = $upload_dir['baseurl'] . '/ybt-app/';
?>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-header__content">
            <div class="ybt-hero-header__icon">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <div class="ybt-hero-header__text">
                <h1>App Updates</h1>
                <p>Upload a new APK and push the update notification to users on their dashboard. Users will see a banner with a download link.</p>
            </div>
        </div>
    </div>

    <div id="ybt-app-update-notice"></div>

    <div class="ybt-admin-container" style="max-width: 860px;">

        <!-- ===== Current Status Card ===== -->
        <div class="card ybt-glass-card mb-4">
            <div class="card-header ybt-glass-card__header">
                <h3><i class="fas fa-satellite-dish"></i> Current Live Version</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <?php if ($current_version && $current_url): ?>
                    <div class="d-flex flex-wrap gap-4 align-items-center">
                        <div>
                            <small class="ybt-text-muted d-block">Version</small>
                            <strong class="ybt-text-heading" style="font-size:1.4rem;"><?php echo esc_html($current_version); ?></strong>
                        </div>
                        <div class="flex-grow-1">
                            <small class="ybt-text-muted d-block">Download URL</small>
                            <a href="<?php echo esc_url($current_url); ?>" target="_blank" class="ybt-link" style="word-break:break-all;">
                                <?php echo esc_html($current_url); ?>
                            </a>
                        </div>
                        <div>
                            <small class="ybt-text-muted d-block">Banner Visible to Users</small>
                            <span class="ybt-badge <?php echo $update_enabled ? 'ybt-badge--active' : 'ybt-badge--inactive'; ?>">
                                <?php echo $update_enabled ? '✅ Active' : '❌ Hidden'; ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($current_msg): ?>
                        <div class="mt-3 p-3 ybt-glass-inset">
                            <small class="ybt-text-muted">Changelog shown to users:</small>
                            <div><?php echo nl2br(esc_html($current_msg)); ?></div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="ybt-text-muted mb-0"><em>No update has been pushed yet. Fill in the form below to push your first update.</em></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== Push Update Form ===== -->
        <div class="card ybt-glass-card mb-4">
            <div class="card-header ybt-glass-card__header">
                <h3><i class="fas fa-rocket"></i> Push New App Update</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <form id="ybt-app-update-form" enctype="multipart/form-data">
                    <table class="form-table">
                        <tr>
                            <th scope="row">Show Update Banner</th>
                            <td>
                                <label class="ybt-switch">
                                    <input type="checkbox" name="update_enabled" value="1" <?php checked($update_enabled, 1); ?>>
                                    <span class="slider round"></span>
                                </label>
                                <p class="description">Turn this ON to show the update banner on the user dashboard. Turn OFF to hide it.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">App Version <span style="color:var(--ybt-danger);">*</span></th>
                            <td>
                                <input type="text" name="app_version" class="regular-text"
                                       value="<?php echo esc_attr($current_version); ?>"
                                       placeholder="e.g. 2.0.0" required>
                                <p class="description">Enter the new version number (e.g. 2.0.0). This is shown in the banner.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">APK File</th>
                            <td>
                                <input type="file" name="apk_file" accept=".apk">
                                <p class="description">Upload a new APK file (max 50MB). The download URL will be auto-filled. You can also manually set the URL below.</p>
                                <?php if (!empty($apk_files)): ?>
                                    <div class="mt-2 p-3 ybt-glass-inset">
                                        <strong>Existing APK files:</strong>
                                        <ul class="mb-0 mt-1">
                                            <?php foreach ($apk_files as $f):
                                                $fname = basename($f);
                                                $furl  = $apk_base_url . $fname;
                                                $fsize = round(filesize($f) / 1048576, 1);
                                            ?>
                                                <li>
                                                    <a href="<?php echo esc_url($furl); ?>" target="_blank" class="ybt-link"><?php echo esc_html($fname); ?></a>
                                                    <span class="ybt-text-muted">(<?php echo $fsize; ?> MB)</span>
                                                    <button type="button" class="btn btn-xs btn-link ybt-use-apk-url"
                                                            data-url="<?php echo esc_attr($furl); ?>"
                                                            style="font-size:0.8rem; padding:0 6px;">
                                                        Use this
                                                    </button>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Download URL</th>
                            <td>
                                <input type="url" name="download_url" id="ybt-download-url" class="large-text"
                                       value="<?php echo esc_attr($current_url); ?>"
                                       placeholder="https://yoursite.com/.../ybt-packer.apk">
                                <p class="description">Direct download link to the APK. Auto-filled when you upload above, or paste a custom URL.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">What's New / Changelog</th>
                            <td>
                                <textarea name="update_message" rows="4" class="large-text"
                                          placeholder="e.g. - Bug fixes&#10;- Improved tracking display&#10;- Faster load times"><?php echo esc_textarea($current_msg); ?></textarea>
                                <p class="description">This is shown to users as a subtitle under the version number. Keep it short and user-friendly.</p>
                            </td>
                        </tr>
                    </table>

                    <div class="d-flex gap-3 mt-3">
                        <button type="submit" class="button button-primary button-large ybt-btn-primary">
                            <i class="dashicons dashicons-upload" style="margin-top:3px;"></i> Save &amp; Push Update
                        </button>
                        <button type="button" id="ybt-hide-update-btn" class="button button-secondary button-large ybt-btn-secondary">
                            <i class="dashicons dashicons-hidden" style="margin-top:3px;"></i> Hide Update Banner
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===== REST API Info ===== -->
        <div class="card ybt-glass-card">
            <div class="card-header ybt-glass-card__header">
                <h3><i class="fas fa-plug"></i> Android App — Auto-Update Check API</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <p>Your Android app can call this REST endpoint to check for updates automatically:</p>
                <div class="ybt-glass-code">
                    <span class="ybt-glass-code__method">GET</span> <?php echo esc_html(rest_url('ybt/v1/app-version')); ?>
                </div>
                <p class="mt-3 mb-1"><strong>Sample Response:</strong></p>
                <pre class="ybt-glass-pre">{
  "latest_version": "2.0.0",
  "download_url": "https://yoursite.com/.../ybt-packer-v2.0.apk",
  "message": "Bug fixes and performance improvements",
  "update_available": true
}</pre>
                <p class="description">In your Android app, compare the <code>latest_version</code> field to the app's current version string and redirect the user to <code>download_url</code> if an update is available.</p>
            </div>
        </div>

    </div><!-- .ybt-admin-container -->
</div><!-- .wrap .ybt-admin-wrapper -->

<style>
.ybt-admin-wrapper {
    --ybt-primary: #0B7A70;
    --ybt-primary-rgb: 13, 148, 136;
    --ybt-secondary: #0891B2;
    --ybt-secondary-rgb: 8, 145, 178;
    --ybt-gold: #D4A843;
    --ybt-gold-rgb: 212, 168, 67;
}

/* ── Hero Header ─────────────────────────────────────────────── */
.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-secondary) 100%);
    border-radius: 16px;
    padding: 32px 40px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(var(--ybt-primary-rgb), 0.3);
}
.ybt-hero-header::before {
    content: '';
    position: absolute;
    top: -60%;
    right: -20%;
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.ybt-hero-header::after {
    content: '';
    position: absolute;
    bottom: -40%;
    left: -10%;
    width: 350px;
    height: 350px;
    background: radial-gradient(circle, rgba(212,168,67,0.1) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.ybt-hero-header__content {
    display: flex;
    align-items: center;
    gap: 24px;
    position: relative;
    z-index: 1;
}
.ybt-hero-header__icon {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    background: rgba(255,255,255,0.18);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #fff;
    flex-shrink: 0;
}
.ybt-hero-header__text h1 {
    margin: 0 0 6px 0;
    font-size: 1.75rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: -0.02em;
}
.ybt-hero-header__text p {
    margin: 0;
    color: rgba(255,255,255,0.85);
    font-size: 0.95rem;
    line-height: 1.5;
    max-width: 620px;
}

/* ── Glass Card System ──────────────────────────────────────── */
.ybt-glass-card {
    background: var(--ybt-card-bg) !important;
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    border: 1px solid var(--ybt-card-border) !important;
    border-radius: 14px !important;
    box-shadow: var(--ybt-card-shadow) !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    overflow: hidden;
}
.ybt-glass-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 40px rgba(var(--ybt-primary-rgb), 0.12) !important;
}
.ybt-glass-card__header {
    background: linear-gradient(135deg, rgba(var(--ybt-primary-rgb), 0.08) 0%, rgba(var(--ybt-secondary-rgb), 0.05) 100%) !important;
    border-bottom: 1px solid var(--ybt-border) !important;
    padding: 14px 24px !important;
}
.ybt-glass-card__header h3 {
    margin: 0 !important;
    font-size: 1.05em !important;
    color: var(--ybt-primary) !important;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}
.ybt-glass-card__header h3 i {
    color: var(--ybt-gold);
}

/* ── Utility Classes ─────────────────────────────────────────── */
.ybt-text-muted { color: var(--ybt-text-muted); }
.ybt-text-heading { color: var(--ybt-heading); }
.ybt-link { color: var(--ybt-primary); text-decoration: none; }
.ybt-link:hover { color: var(--ybt-secondary); text-decoration: underline; }

.ybt-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    letter-spacing: 0.01em;
}
.ybt-badge--active {
    background: var(--ybt-badge-active-bg);
    color: var(--ybt-badge-active-text);
    border: 1px solid rgba(16, 185, 129, 0.2);
}
.ybt-badge--inactive {
    background: var(--ybt-badge-inactive-bg);
    color: var(--ybt-badge-inactive-text);
    border: 1px solid rgba(100, 116, 139, 0.2);
}

.ybt-glass-inset {
    background: var(--ybt-inset-bg);
    border: 1px solid var(--ybt-border);
    border-radius: 10px;
}

/* ── Code Blocks ─────────────────────────────────────────────── */
.ybt-glass-code {
    background: var(--ybt-code-bg);
    color: var(--ybt-code-text);
    padding: 14px 18px;
    border-radius: 10px;
    font-family: monospace;
    font-size: 0.92rem;
    word-break: break-all;
    border: 1px solid rgba(255,255,255,0.05);
}
.ybt-glass-code__method {
    display: inline-block;
    background: rgba(var(--ybt-primary-rgb), 0.7);
    color: #fff;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 700;
    margin-right: 8px;
    vertical-align: middle;
}
.ybt-glass-pre {
    background: var(--ybt-pre-bg);
    border-radius: 10px;
    padding: 14px;
    font-size: 0.87rem;
    border: 1px solid var(--ybt-border);
}

/* ── Toggle Switch ───────────────────────────────────────────── */
.ybt-switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
    vertical-align: middle;
    margin-right: 10px;
}
.ybt-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.ybt-switch .slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #cbd5e1;
    transition: 0.4s;
    border-radius: 34px;
}
.ybt-switch .slider:before {
    position: absolute;
    content: "";
    height: 16px;
    width: 16px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: 0.4s;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}
.ybt-switch input:checked + .slider {
    background-color: var(--ybt-primary);
}
.ybt-switch input:checked + .slider:before {
    transform: translateX(26px);
}

/* ── Button Overrides ────────────────────────────────────────── */
.ybt-btn-primary {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-secondary) 100%) !important;
    border: none !important;
    color: #fff !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 14px rgba(var(--ybt-primary-rgb), 0.3) !important;
    transition: all 0.2s ease !important;
    font-weight: 600;
}
.ybt-btn-primary:hover {
    box-shadow: 0 6px 20px rgba(var(--ybt-primary-rgb), 0.4) !important;
    transform: translateY(-1px);
    background: linear-gradient(135deg, var(--ybt-secondary) 0%, var(--ybt-primary) 100%) !important;
}
.ybt-btn-secondary {
    border-radius: 10px !important;
    border: 1px solid var(--ybt-border) !important;
    transition: all 0.2s ease !important;
}
.ybt-btn-secondary:hover {
    border-color: var(--ybt-primary) !important;
    color: var(--ybt-primary) !important;
}

/* ── Notice Area ─────────────────────────────────────────────── */
#ybt-app-update-notice .notice {
    margin: 10px 0;
    border-radius: 10px;
}

/* ── Responsive ──────────────────────────────────────────────── */
@media (max-width: 782px) {
    .ybt-hero-header {
        padding: 24px 20px;
    }
    .ybt-hero-header__content {
        flex-direction: column;
        text-align: center;
    }
    .ybt-hero-header__text p {
        max-width: 100%;
    }
}
</style>

<!-- JS extracted to admin-page-app-updates.js and enqueued via wp_enqueue_script -->

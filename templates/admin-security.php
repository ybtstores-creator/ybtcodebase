<?php
if (!defined('ABSPATH')) exit;

global $wpdb;
?>
<style>
.ybt-admin-wrapper .ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, #0891B2 100%);
    border-radius: 16px;
    padding: 40px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 8px 32px rgba(11, 122, 112, 0.3);
    position: relative;
    overflow: hidden;
}
.ybt-admin-wrapper .ybt-hero-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 50%;
    pointer-events: none;
}
.ybt-admin-wrapper .ybt-hero-header .ybt-hero-icon {
    width: 72px;
    height: 72px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    color: #fff;
    flex-shrink: 0;
}
.ybt-admin-wrapper .ybt-hero-header h1 {
    color: #fff;
    font-size: 28px;
    font-weight: 700;
    margin: 0;
    letter-spacing: -0.5px;
}
.ybt-admin-wrapper .ybt-hero-header p {
    color: rgba(255, 255, 255, 0.85);
    margin: 6px 0 0;
    font-size: 15px;
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div>
            <h1>Security</h1>
            <p>Monitor and protect your site with real-time security insights</p>
        </div>
    </div>

    <div id="security-loading" style="text-align:center;padding:50px;">
        <p>Loading security data...</p>
    </div>

    <div id="security-content" style="display:none;">
        <div class="ybt-alert ybt-alert--info">
            <p><strong>Security Status:</strong> <span id="security-status">Monitoring...</span></p>
        </div>

        <div class="ybt-stats-grid">
            <div class="ybt-stat-card">
                <div class="ybt-stat-icon danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Failed Logins (24h)</div>
                    <div class="ybt-stat-value" id="stat-failed-logins">0</div>
                </div>
            </div>
            <div class="ybt-stat-card">
                <div class="ybt-stat-icon warning">
                    <i class="fas fa-user-secret"></i>
                </div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Suspicious IPs</div>
                    <div class="ybt-stat-value" id="stat-suspicious-ips">0</div>
                </div>
            </div>
            <div class="ybt-stat-card">
                <div class="ybt-stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Total Users</div>
                    <div class="ybt-stat-value" id="stat-total-users">0</div>
                </div>
            </div>
            <div class="ybt-stat-card">
                <div class="ybt-stat-icon info">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Admin Users</div>
                    <div class="ybt-stat-value" id="stat-admin-users">0</div>
                </div>
            </div>
        </div>

        <div class="ybt-grid ybt-grid--2col" style="gap: 20px; margin: 20px 0;">
            <div class="ybt-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Suspicious IPs</h3>
                <div id="suspicious-ips-list"></div>
            </div>

            <div class="ybt-card">
                <h3><i class="fas fa-bell"></i> Recent Security Events</h3>
                <div id="security-events-list"></div>
            </div>
        </div>

        <div class="ybt-card">
            <div class="ybt-card-header">
                <h3 class="ybt-card-title"><i class="fas fa-history"></i> Login Attempts Log</h3>
            </div>
            <?php
            $login_attempts = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}ybt_login_attempts ORDER BY attempt_time DESC LIMIT 50"
            );
            ?>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Username</th>
                        <th>IP Address</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($login_attempts): ?>
                        <?php foreach ($login_attempts as $attempt): ?>
                            <tr>
                                <td><?php echo date('M j, Y g:i A', strtotime($attempt->attempt_time)); ?></td>
                                <td><?php echo esc_html($attempt->username); ?></td>
                                <td><?php echo esc_html($attempt->ip_address); ?></td>
                                <td>
                                    <?php if ($attempt->success): ?>
                                        <span class="dashicons dashicons-yes" style="color:var(--ybt-success);"></span> Success
                                    <?php else: ?>
                                        <span class="dashicons dashicons-no" style="color:var(--ybt-danger);"></span> Failed
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No login attempts recorded</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ybt-card">
            <div class="ybt-card-header">
                <h3 class="ybt-card-title"><i class="fas fa-cog"></i> Security Settings</h3>
            </div>
            <div class="ybt-alert ybt-alert--warning">
                <p><strong>Active Security Features:</strong></p>
                <ul>
                    <li>✓ Rate limiting on all AJAX endpoints</li>
                    <li>✓ Login attempt tracking and blocking (5 attempts per 15 minutes)</li>
                    <li>✓ IP-based security monitoring</li>
                    <li>✓ Strong password requirements (8+ chars, uppercase, lowercase, numbers)</li>
                    <li>✓ Username validation (3-20 chars, alphanumeric only)</li>
                    <li>✓ CSRF protection via nonces</li>
                    <li>✓ SQL injection prevention</li>
                    <li>✓ XSS protection via sanitization</li>
                    <li>✓ CORS whitelist protection (replaced wildcard)</li>
                </ul>
            </div>
        </div>

        <!-- CORS Settings -->
        <div class="ybt-card">
            <div class="ybt-card-header">
                <h3 class="ybt-card-title"><i class="fas fa-lock"></i> SSL & HTTPS Enforcement</h3>
            </div>
            <p>Configure how the plugin handles secure connections. For production sites, it is highly recommended to enable strict enforcement.</p>
            
            <form id="ybt-ssl-settings-form" method="post">
                <?php wp_nonce_field('ybt_ssl_settings', 'ybt_ssl_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="ybt_enforce_https">Enforce Strict HTTPS</label>
                        </th>
                        <td>
                            <label class="ybt-switch">
                                <input type="checkbox" id="ybt_enforce_https" name="ybt_enforce_https" 
                                       <?php checked(get_option('ybt_enforce_https', '1'), '1'); ?>>
                                <span class="ybt-slider round"></span>
                            </label>
                            <p class="description">
                                Automatically redirects all users to the HTTPS version of the site and requires SSL for login.<br>
                                <strong>Note:</strong> If you are on <code>localhost</code> and your server doesn't support HTTPS, keep this disabled to avoid character/login issues.
                            </p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <button type="submit" class="button button-primary" id="ybt-save-ssl-settings">
                        Update Security Protocol
                    </button>
                    <span id="ybt-ssl-message" style="margin-left:10px;"></span>
                </p>
            </form>
        </div>

        <style>
            .ybt-switch { position: relative; display: inline-block; width: 50px; height: 24px; vertical-align: middle; }
            .ybt-switch input { opacity: 0; width: 0; height: 0; }
            .ybt-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
            .ybt-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
            input:checked + .ybt-slider { background-color: var(--ybt-success); }
            input:focus + .ybt-slider { box-shadow: 0 0 1px var(--ybt-success); }
            input:checked + .ybt-slider:before { transform: translateX(26px); }
        </style>

        <!-- CORS Settings -->
        <div class="ybt-card">
            <div class="ybt-card-header">
                <h3 class="ybt-card-title"><i class="fas fa-exchange-alt"></i> CORS Settings (Mobile App Connectivity)</h3>
            </div>
            <p>Configure allowed origins for mobile app and cross-origin API access. The mobile app must connect from an allowed origin.</p>
            
            <form id="ybt-cors-settings-form" method="post">
                <?php wp_nonce_field('ybt_cors_settings', 'ybt_cors_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="ybt_allowed_origins">Allowed Origins (comma-separated)</label>
                        </th>
                        <td>
                            <input type="text" id="ybt_allowed_origins" name="ybt_allowed_origins" 
                                   class="regular-text" 
                                   value="<?php echo esc_attr(get_option('ybt_allowed_cors_origins', '')); ?>"
                                   placeholder="https://ybtpackingservice.com, https://yourdomain.com">
                            <p class="description">
                                Enter allowed origins for cross-origin requests. Separate multiple origins with commas.<br>
                                <strong>Examples:</strong><br>
                                • Mobile app: https://ybtpackingservice.com<br>
                                • Local development: http://localhost:8080, http://127.0.0.1:8080<br>
                                • Android emulator: http://10.0.2.2
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="ybt_mobile_api_url">Mobile App API Base URL</label>
                        </th>
                        <td>
                            <input type="url" id="ybt_mobile_api_url" name="ybt_mobile_api_url" 
                                   class="regular-text" 
                                   value="<?php echo esc_attr(get_option('ybt_mobile_api_url', get_option('siteurl'))); ?>"
                                   placeholder="https://yourwordpresssite.com">
                            <p class="description">
                                The base URL for the mobile app to connect to. This is used to generate APIendpoints.
                            </p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <button type="submit" class="button button-primary" id="ybt-save-cors-settings">
                        Save CORS Settings
                    </button>
                    <span id="ybt-cors-message" style="margin-left:10px;"></span>
                </p>
            </form>
        </div>

        <!-- Mobile App Connection Test -->
        <div class="ybt-card">
            <div class="ybt-card-header">
                <h3 class="ybt-card-title"><i class="fas fa-mobile-alt"></i> Mobile App Connectivity</h3>
            </div>
            <p>Test if your mobile app can connect to the server.</p>
            
            <div style="margin-top:15px;">
                <button type="button" class="ybt-btn ybt-btn--primary" id="ybt-test-api-connection">
                    <i class="fas fa-plug"></i> Test API Connection
                </button>
                <button type="button" class="ybt-btn ybt-btn--secondary" id="ybt-test-login">
                    <i class="fas fa-sign-in-alt"></i> Test Login Endpoint
                </button>
            </div>
            
            <div id="ybt-api-test-results" style="margin-top:20px;display:none;">
                <div class="ybt-alert ybt-alert--info" id="ybt-api-test-notice">
                    <p id="ybt-api-test-message"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-security.js and enqueued via wp_enqueue_script -->

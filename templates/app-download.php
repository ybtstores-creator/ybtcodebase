<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
?>
<div style="max-width: 800px; margin: 0 auto; padding: 20px; text-align: center;">
    <h1>📱 YBT Packer Service Mobile App</h1>

    <!-- Download Button Section -->
    <div style="background: linear-gradient(135deg, #1e7a1e, #32a852); color: white; padding: 30px; border-radius: 12px; margin: 20px 0;">
        <h2 style="color: white; margin-top: 0;">Download for Android</h2>
        <p style="font-size: 18px;">Track and manage your packages on the go</p>

        <?php $apk_url = get_option('ybt_app_download_url', wp_upload_dir()['baseurl'] . '/ybt-app/ybt-packer-v1.0.apk'); ?>
        <a href="<?php echo esc_url( $apk_url ); ?>"
           download
           style="display: inline-block; background: #DAA520; color: white; padding: 15px 40px;
                  text-decoration: none; border-radius: 8px; font-size: 18px; font-weight: bold;
                  margin: 20px 0;">
            ⬇️ Download APK (v1.0)
        </a>

        <p style="font-size: 14px; margin-top: 20px;">
            Version 1.0 | Android 5.0+
        </p>
    </div>

    <!-- Features Section -->
    <div style="background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: left;">
        <h3>✨ Features</h3>
        <ul style="font-size: 16px; line-height: 1.8;">
            <li>📦 Real-time package tracking</li>
            <li>🔔 Status notifications</li>
            <li>📍 Warehouse information</li>
            <li>💳 Payment details with QR codes</li>
            <li>💬 Direct support chat</li>
            <li>📸 Image attachments</li>
        </ul>
    </div>

    <!-- Installation Instructions -->
    <div style="background: #fff9e6; border-left: 4px solid #DAA520; padding: 20px; margin: 20px 0; text-align: left;">
        <h3>📋 How to Install</h3>
        <ol style="font-size: 16px; line-height: 1.8;">
            <li><strong>Download the APK</strong> - Click the download button above</li>
            <li><strong>Enable Unknown Sources</strong>:
                <ul>
                    <li>Go to Settings → Security (or Privacy)</li>
                    <li>Enable "Install from Unknown Sources"</li>
                </ul>
            </li>
            <li><strong>Install the app</strong>:
                <ul>
                    <li>Open your Downloads folder</li>
                    <li>Tap the APK file</li>
                    <li>Tap "Install"</li>
                </ul>
            </li>
            <li><strong>Open and enjoy!</strong> 🎉</li>
        </ol>
    </div>

    <!-- Security Note -->
    <div style="background: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h3>🔒 Security Note</h3>
        <p>This is the official YBT Packer Service app. Always download from this official website.</p>
    </div>

    <!-- Support Section -->
    <div style="margin: 30px 0;">
        <h3>Need Help?</h3>
        <p>Contact us: <a href="mailto:info@ybtpackingservice.com">info@ybtpackingservice.com</a></p>
    </div>
</div>

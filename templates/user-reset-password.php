<?php
if (!defined('ABSPATH')) exit;

$key = isset($_GET['key']) ? sanitize_text_field($_GET['key']) : '';
$login = isset($_GET['login']) ? sanitize_text_field($_GET['login']) : '';
$is_reset_step = !empty($key) && !empty($login);

add_action('wp_head', function() {
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">';
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />';
}, 1);

add_action('wp_head', function() {
    echo '<style>
        #wpadminbar { display: none !important; }
        body.admin-bar { margin-top: 0 !important; }
        html { margin-top: 0 !important; }
    </style>';
}, 2);
?>

<style>
.auth-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(160deg, #F0FDFA 0%, #ECFEFF 40%, #F0F9FF 100%);
    padding: 24px;
    position: relative;
    overflow: hidden;
}
.auth-page::before {
    content: '';
    position: absolute;
    top: -200px;
    right: -200px;
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(11, 122, 112, 0.05) 0%, transparent 70%);
    pointer-events: none;
}
.auth-card {
    width: 100%;
    max-width: 420px;
    background: white;
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(15, 23, 42, 0.08);
    overflow: hidden;
    position: relative;
    z-index: 1;
}
.auth-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0B7A70, #D4A843);
}
.auth-header {
    text-align: center;
    padding: 40px 32px 0;
}
.auth-header img { max-height: 52px; margin-bottom: 20px; }
.auth-header h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 1.5rem;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.02em;
    margin: 0 0 8px;
}
.auth-header p { font-size: 0.9rem; color: #64748B; margin: 0; }
.auth-body { padding: 32px; }
.auth-body .form-label {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.8rem;
    font-weight: 600;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 6px;
}
.auth-body .form-control {
    border-radius: 10px;
    border: 1.5px solid #E2E8F0;
    padding: 12px 14px;
    font-size: 0.9rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.auth-body .form-control:focus {
    border-color: #0B7A70;
    box-shadow: 0 0 0 3px rgba(11, 122, 112, 0.08);
}
.auth-body .btn-primary {
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 600;
    font-size: 0.95rem;
    background: linear-gradient(135deg, #0B7A70, #0D9488);
    border: none;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 12px rgba(11, 122, 112, 0.2);
}
.auth-body .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(11, 122, 112, 0.3);
}
.auth-footer {
    text-align: center;
    padding: 0 32px 32px;
}
.auth-footer a {
    font-size: 0.85rem;
    color: #0B7A70;
    font-weight: 600;
    text-decoration: none;
}
.auth-footer a:hover { color: #064E3B; }
</style>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <img src="<?php echo YBT_PLUGIN_URL; ?>assets/ybt-logo-main.png" alt="YBT Packer">
            <h1>Account Recovery</h1>
            <p><?php echo $is_reset_step ? 'Set your new password' : 'Enter your email to receive a reset link'; ?></p>
        </div>

        <div class="auth-body">
            <div id="reset-message" class="alert" style="display:none; word-break: break-word;"></div>

            <?php if ($is_reset_step): ?>
                <form id="ybt-process-reset-form">
                    <input type="hidden" name="key" value="<?php echo esc_attr($key); ?>">
                    <input type="hidden" name="login" value="<?php echo esc_attr($login); ?>">
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" name="pass1" required minlength="8" autocomplete="new-password" placeholder="Min. 8 characters">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="pass2" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                    </div>
                    <button type="submit" class="btn btn-primary">Save New Password</button>
                </form>
            <?php else: ?>
                <form id="ybt-request-reset-form">
                    <div class="mb-3">
                        <label class="form-label">Username or Email</label>
                        <input type="text" class="form-control" name="user_login" required placeholder="Enter your username or email">
                    </div>
                    <button type="submit" class="btn btn-primary">Send Reset Link</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="auth-footer">
            <a href="<?php echo home_url('/login/'); ?>"><i class="fas fa-arrow-left me-1"></i> Back to Login</a>
        </div>
    </div>
</div>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
jQuery(document).ready(function($) {
    var nonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.nonce) ? ybt_ajax.nonce : '<?php echo esc_js(wp_create_nonce('ybt_nonce')); ?>';
    var ajaxUrl = (typeof ybt_ajax !== 'undefined' && ybt_ajax.ajax_url) ? ybt_ajax.ajax_url : '<?php echo admin_url('admin-ajax.php'); ?>';
    var msg = $('#reset-message');

    function showError(xhr, status, error) {
        var errorMsg = '<strong>Error:</strong> ' + error;
        if (xhr.responseText) {
            var cleanText = xhr.responseText.replace(/<[^>]*>?/gm, '');
            if (cleanText.length > 200) cleanText = cleanText.substring(0, 200) + '...';
            errorMsg += '<br><small class="text-muted">' + cleanText + '</small>';
        }
        msg.removeClass('alert-success').addClass('alert-danger').html(errorMsg).show();
    }

    $('#ybt-request-reset-form').submit(function(e) {
        e.preventDefault();
        var btn = $(this).find('button');
        var originalText = btn.text();
        btn.prop('disabled', true).text('Sending...');
        msg.hide().removeClass('alert-success alert-danger');

        var fd = new FormData(this);
        fd.append('action', 'ybt_reset_password_request');
        fd.append('nonce', nonce);

        $.ajax({
            url: ajaxUrl, type: 'POST', data: fd, processData: false, contentType: false,
            success: function(res) {
                btn.prop('disabled', false).text(originalText);
                if (res.success) {
                    msg.addClass('alert-success').html('<i class="fas fa-check-circle me-2"></i> ' + res.data).show();
                    $('#ybt-request-reset-form').slideUp();
                } else {
                    msg.addClass('alert-danger').html('<i class="fas fa-exclamation-circle me-2"></i> ' + (res.data || 'Unknown error')).show();
                }
            },
            error: function(xhr, status, error) {
                btn.prop('disabled', false).text(originalText);
                showError(xhr, status, error);
            }
        });
    });

    $('#ybt-process-reset-form').submit(function(e) {
        e.preventDefault();
        var btn = $(this).find('button');
        var originalText = btn.text();
        var p1 = $('input[name="pass1"]').val();
        var p2 = $('input[name="pass2"]').val();

        if (p1 !== p2) {
            msg.addClass('alert-danger').text('Passwords do not match.').show();
            return;
        }

        btn.prop('disabled', true).text('Updating...');
        msg.hide().removeClass('alert-success alert-danger');

        var fd = new FormData(this);
        fd.append('action', 'ybt_reset_password_process');
        fd.append('nonce', nonce);

        $.ajax({
            url: ajaxUrl, type: 'POST', data: fd, processData: false, contentType: false,
            success: function(res) {
                if (res.success) {
                    msg.addClass('alert-success').html('<i class="fas fa-check-circle me-2"></i> ' + res.data).show();
                    $('#ybt-process-reset-form').slideUp();
                    setTimeout(function() { window.location.href = '<?php echo home_url("/login/"); ?>'; }, 2000);
                } else {
                    btn.prop('disabled', false).text(originalText);
                    msg.addClass('alert-danger').html('<i class="fas fa-exclamation-circle me-2"></i> ' + (res.data || 'Unknown error')).show();
                }
            },
            error: function(xhr, status, error) {
                btn.prop('disabled', false).text(originalText);
                showError(xhr, status, error);
            }
        });
    });
});
</script>

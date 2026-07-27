<?php
if (!defined('ABSPATH')) exit;

if (is_user_logged_in()) {
    echo '<script nonce="' . esc_attr(wp_create_nonce('csp-script')) . '">window.location.href="' . home_url('/dashboard/') . '";</script>';
    exit;
}

$popup_enabled = get_option('ybt_popup_enabled');
$popup_message = get_option('ybt_popup_message');
$popup_url = get_option('ybt_popup_url');
$popup_image = get_option('ybt_popup_image');

add_action('wp_head', function() {
    echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>';
    echo '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>';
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



<a href="#login-form" class="ybt-skip-link">Skip to login form</a>
<main id="main-content">
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <img src="<?php echo ybt_get_logo_url(); ?>" alt="YBT Packer Service">
            <h1>YBT Packer Service</h1>
            <h2>Welcome back</h2>
            <p>Sign in to manage your packages</p>
        </div>

        <div class="auth-body">
            <div id="login-message" class="alert" style="display:none;" aria-live="polite"></div>

            <form id="login-form" method="POST">
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required autofocus autocomplete="username" spellcheck="false">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>

                <div class="auth-extras">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="<?php echo home_url('/reset-password/'); ?>">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary" id="loginBtn">Sign In</button>
            </form>
        </div>

        <div class="auth-footer">
            <p>Don't have an account? <a href="<?php echo home_url('/register/'); ?>">Create one</a></p>
            <p class="guest-link"><a href="<?php echo home_url('/anonymous/'); ?>">Continue as Guest</a></p>
        </div>
    </div>
</div>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
var ybtNonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.nonce) ? ybt_ajax.nonce : '<?php echo esc_js(wp_create_nonce('ybt_nonce')); ?>';
var ybtAjaxUrl = (typeof ybt_ajax !== 'undefined' && ybt_ajax.ajax_url) ? ybt_ajax.ajax_url : '<?php echo admin_url('admin-ajax.php'); ?>';

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('login-form').addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = document.getElementById('loginBtn');
        var msg = document.getElementById('login-message');
        var originalText = btn.innerText;

        btn.disabled = true;
        btn.innerText = 'Signing in...';
        msg.style.display = 'none';
        msg.className = 'alert';

        var fd = new FormData(this);
        fd.append('action', 'ybt_ajax_login');
        fd.append('nonce', ybtNonce);

        fetch(ybtAjaxUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
        .then(function(r) {
            if (!r.ok) throw new Error('HTTP error! status: ' + r.status);
            return r.json();
        })
        .then(function(d) {
            if (d.success) {
                msg.className = 'alert alert-success';
                msg.innerText = d.data && d.data.message ? d.data.message : 'Success! Redirecting...';
                msg.style.display = 'block';
                var redirectUrl = (d.data && d.data.redirect) ? d.data.redirect : '<?php echo home_url('/dashboard/'); ?>';
                setTimeout(function() { window.location.href = redirectUrl; }, 500);
            } else {
                msg.className = 'alert alert-danger';
                msg.innerText = (typeof d.data === 'string') ? d.data : (d.data && d.data.message ? d.data.message : 'Login failed');
                msg.style.display = 'block';
                btn.disabled = false;
                btn.innerText = originalText;
            }
        })
        .catch(function(e) {
            msg.className = 'alert alert-danger';
            msg.innerText = 'Network error. Please check your connection and try again.';
            msg.style.display = 'block';
            btn.disabled = false;
            btn.innerText = originalText;
        });
    });
});
</script>

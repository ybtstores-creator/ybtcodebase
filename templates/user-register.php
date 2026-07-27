<?php
if (!defined('ABSPATH')) exit;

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

<a href="#registerForm" class="ybt-skip-link">Skip to registration form</a>
<main id="main-content">
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <img src="<?php echo ybt_get_logo_url(); ?>" alt="YBT Packer Service">
            <h1>YBT Packer Service</h1>
            <h2>Create your account</h2>
            <p>Start managing your packages today</p>
        </div>

        <div class="auth-body">
            <div id="register-message" class="alert" style="display:none;" aria-live="polite"></div>

            <form id="registerForm" method="post">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Choose a username" required autocomplete="username" spellcheck="false">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" required autocomplete="email" spellcheck="false">
                </div>

                <div class="mb-3">
                    <label for="mobile_number" class="form-label">Mobile Number</label>
                    <input type="tel" class="form-control" id="mobile_number" name="mobile_number" placeholder="+234..." required autocomplete="tel" inputmode="tel">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Min. 8 characters" required autocomplete="new-password">
                    <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                    <div class="strength-text" id="password-feedback"></div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary" id="registerBtn">Create Account</button>
            </form>
        </div>

        <div class="auth-footer">
            <p>Already have an account? <a href="<?php echo esc_url(home_url('/login/')); ?>">Sign in</a></p>
            <p class="guest-link"><a href="<?php echo esc_url(home_url('/anonymous/')); ?>">Continue as Guest</a></p>
        </div>
    </div>
</div>

<script nonce="<?php echo esc_attr(wp_create_nonce('csp-script')); ?>">
document.addEventListener('DOMContentLoaded', function() {
    var passwordInput = document.getElementById('password');
    var strengthFill = document.getElementById('strength-fill');
    var feedbackEl = document.getElementById('password-feedback');
    var form = document.getElementById('registerForm');
    var registerBtn = document.getElementById('registerBtn');
    var messageEl = document.getElementById('register-message');

    if (!form) return;

    function updateStrength(password) {
        var strength = 0;
        if (password.length >= 8) strength += 25;
        if (/[a-z]/.test(password)) strength += 25;
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;

        strengthFill.className = 'strength-fill';
        if (strength < 50) {
            strengthFill.classList.add('weak');
            feedbackEl.textContent = 'Weak — add uppercase, numbers';
            feedbackEl.style.color = '#EF4444';
        } else if (strength < 75) {
            strengthFill.classList.add('medium');
            feedbackEl.textContent = 'Medium — almost there';
            feedbackEl.style.color = '#F59E0B';
        } else {
            strengthFill.classList.add('strong');
            feedbackEl.textContent = 'Strong password';
            feedbackEl.style.color = '#10B981';
        }
    }

    passwordInput.addEventListener('input', function() {
        updateStrength(this.value);
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        var username = document.getElementById('username').value.trim();
        var email = document.getElementById('email').value.trim();
        var mobile_number = document.getElementById('mobile_number').value.trim();
        var password = document.getElementById('password').value;
        var confirm_password = document.getElementById('confirm_password').value;

        registerBtn.disabled = true;
        registerBtn.textContent = 'Creating account...';
        messageEl.style.display = 'none';

        var ajaxUrl = (typeof ybt_ajax !== 'undefined' && ybt_ajax.ajax_url) ? ybt_ajax.ajax_url : '<?php echo admin_url('admin-ajax.php'); ?>';
        var nonce = (typeof ybt_ajax !== 'undefined' && ybt_ajax.nonce) ? ybt_ajax.nonce : '<?php echo esc_js(wp_create_nonce('ybt_nonce')); ?>';

        var fd = new FormData();
        fd.append('action', 'ybt_register_user');
        fd.append('nonce', nonce);
        fd.append('username', username);
        fd.append('email', email);
        fd.append('mobile_number', mobile_number);
        fd.append('password', password);
        fd.append('confirm_password', confirm_password);

        fetch(ajaxUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        }).then(function(res) {
            return res.json();
        }).then(function(response) {
            if (response.success) {
                messageEl.className = 'alert alert-success';
                messageEl.textContent = response.data;
                messageEl.style.display = 'block';
                setTimeout(function() {
                    window.location.href = '<?php echo esc_url(home_url('/dashboard/')); ?>';
                }, 1000);
            } else {
                messageEl.className = 'alert alert-danger';
                messageEl.textContent = response.data || 'Registration failed';
                messageEl.style.display = 'block';
                registerBtn.disabled = false;
                registerBtn.textContent = 'Create Account';
            }
        }).catch(function() {
            messageEl.className = 'alert alert-danger';
            messageEl.textContent = 'Registration failed. Please try again.';
            messageEl.style.display = 'block';
            registerBtn.disabled = false;
            registerBtn.textContent = 'Create Account';
        });
    });
});
</script>

<?php
if (!defined('ABSPATH')) exit;

$rate_per_kg = get_option('ybt_rate_per_kg', 3.5);

add_action('wp_head', function() {
    echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>';
    echo '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>';
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">';
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />';
}, 1);

add_action('wp_head', function() {
    echo '<style>
        #wpadminbar { display: none !important; }
        body.admin-bar { margin-top: 0 !important; padding-top: 0 !important; }
        html { margin-top: 0 !important; }
    </style>';
}, 2);
?>

<style>
/* ================================================================
   HOME PAGE — Redesigned
   ================================================================ */
.ybt-home-hero {
    position: relative;
    padding: 80px 0 60px;
    overflow: hidden;
    background: linear-gradient(160deg, #F0FDFA 0%, #ECFEFF 40%, #F0F9FF 100%);
    min-height: 60vh;
    display: flex;
    align-items: center;
}

.ybt-home-hero::before {
    content: '';
    position: absolute;
    top: -200px;
    right: -200px;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(11, 122, 112, 0.06) 0%, transparent 70%);
    pointer-events: none;
}

.ybt-home-hero::after {
    content: '';
    position: absolute;
    bottom: -100px;
    left: -100px;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(212, 168, 67, 0.05) 0%, transparent 70%);
    pointer-events: none;
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 16px;
    background: rgba(11, 122, 112, 0.08);
    border: 1px solid rgba(11, 122, 112, 0.15);
    border-radius: 9999px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.78rem;
    font-weight: 600;
    color: #0B7A70;
    letter-spacing: 0.02em;
    margin-bottom: 24px;
}

.hero-badge i {
    font-size: 0.65rem;
}

.hero-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(2.2rem, 5vw, 3.5rem);
    font-weight: 800;
    color: #0F172A;
    line-height: 1.08;
    letter-spacing: -0.03em;
    margin-bottom: 20px;
}

.hero-title .accent {
    background: linear-gradient(135deg, #0B7A70, #0891B2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}    .hero-subtitle {
    font-size: 1.1rem;
    color: #475569;
    line-height: 1.65;
    max-width: 480px;
    margin-bottom: 32px;
}

.hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-hero-primary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 28px;
    background: linear-gradient(135deg, #0B7A70, #0D9488);
    color: white;
    border: none;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.95rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 16px rgba(11, 122, 112, 0.2);
}

.btn-hero-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(11, 122, 112, 0.3);
    color: white;
}

.btn-hero-secondary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 28px;
    background: white;
    color: #1E293B;
    border: 1.5px solid #CBD5E1;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.95rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.btn-hero-secondary:hover {
    border-color: #0B7A70;
    color: #0B7A70;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.hero-image-wrapper {
    position: relative;
    z-index: 1;
}

.hero-image-wrapper img {
    border-radius: 20px;
    box-shadow: 0 24px 64px rgba(15, 23, 42, 0.1);
    width: 100%;
    height: 340px;
    object-fit: cover;
}

.hero-image-wrapper::after {
    content: '';
    position: absolute;
    bottom: -12px;
    right: -12px;
    width: 100%;
    height: 100%;
    border: 2px solid rgba(11, 122, 112, 0.1);
    border-radius: 20px;
    z-index: -1;
}

/* ================================================================
   RATE CARD
   ================================================================ */
.rate-section {
    padding: 0 0 80px;
    margin-top: -20px;
    position: relative;
    z-index: 2;
}

.rate-card {
    background: linear-gradient(135deg, #0B7A70 0%, #0D9488 40%, #0891B2 100%);
    border-radius: 20px;
    padding: 48px 40px;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 16px 48px rgba(11, 122, 112, 0.2);
}

.rate-card::before {
    content: '';
    position: absolute;
    top: -60%;
    right: -15%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
    pointer-events: none;
}

.rate-card::after {
    content: '';
    position: absolute;
    bottom: -40%;
    left: -10%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(212, 168, 67, 0.1) 0%, transparent 70%);
    pointer-events: none;
}

.rate-label {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    opacity: 0.8;
    margin-bottom: 12px;
}

.rate-value {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(2.5rem, 6vw, 4rem);
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1;
    margin-bottom: 8px;
}

.rate-value span {
    font-size: 0.4em;
    font-weight: 500;
    opacity: 0.8;
    letter-spacing: 0;
}

.rate-desc {
    font-size: 0.95rem;
    opacity: 0.75;
    max-width: 400px;
    margin: 0 auto;
}

/* ================================================================
   SERVICES SECTION
   ================================================================ */
.section-header {
    text-align: center;
    margin-bottom: 48px;
}

.section-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #0B7A70;
    margin-bottom: 12px;
}

.section-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(1.5rem, 3vw, 2rem);
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.02em;
    margin-bottom: 8px;
}

.section-subtitle {
    font-size: 1rem;
    color: #475569;
    max-width: 500px;
    margin: 0 auto;
}

.service-card {
    background: white;
    border: 1px solid rgba(226, 232, 240, 0.8);
    border-radius: 16px;
    padding: 32px 24px;
    text-align: center;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    height: 100%;
    position: relative;
    overflow: hidden;
}

.service-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--card-accent, #0B7A70);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.service-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
}

.service-card:hover::before {
    opacity: 1;
}

.service-icon {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 1.2rem;
    color: white;
}

.service-card h5 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    color: #0F172A;
    font-size: 1rem;
    margin-bottom: 8px;
}

.service-card p {
    font-size: 0.85rem;
    color: #475569;
    line-height: 1.55;
    margin: 0;
}

/* ================================================================
   HOW IT WORKS — Pipeline
   ================================================================ */
.pipeline-section {
    padding: 80px 0;
    background: linear-gradient(180deg, #F8FAFC 0%, #F0FDFA 100%);
}

.pipeline-step {
    position: relative;
    text-align: center;
    padding: 24px 16px;
}

.pipeline-number {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0B7A70, #0D9488);
    color: white;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 800;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 4px 16px rgba(11, 122, 112, 0.2);
    position: relative;
    z-index: 1;
}

.pipeline-step::after {
    content: '';
    position: absolute;
    top: 48px;
    left: calc(50% + 32px);
    width: calc(100% - 64px);
    height: 2px;
    background: linear-gradient(90deg, rgba(11, 122, 112, 0.2), rgba(11, 122, 112, 0.1));
}

.pipeline-step:last-child::after {
    display: none;
}

.pipeline-step h5 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    color: #0F172A;
    font-size: 0.95rem;
    margin-bottom: 8px;
}

.pipeline-step p {
    font-size: 0.82rem;
    color: #475569;
    line-height: 1.5;
    margin-bottom: 12px;
}

.pipeline-link {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.8rem;
    font-weight: 600;
    color: #0B7A70;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: gap 0.2s ease;
}

.pipeline-link:hover {
    gap: 8px;
    color: #064E3B;
}

/* ================================================================
   WHY CHOOSE US
   ================================================================ */
.feature-card {
    background: white;
    border: 1px solid rgba(226, 232, 240, 0.8);
    border-radius: 16px;
    padding: 32px 24px;
    text-align: center;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    height: 100%;
}

.feature-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
}

.feature-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 1.5rem;
}

.feature-card h5 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    color: #0F172A;
    font-size: 0.95rem;
    margin-bottom: 8px;
}

.feature-card p {
    font-size: 0.82rem;
    color: #475569;
    line-height: 1.5;
    margin: 0;
}

/* ================================================================
   CTA SECTION
   ================================================================ */
.cta-card {
    background: linear-gradient(135deg, #0B7A70 0%, #0D9488 40%, #0891B2 100%);
    border-radius: 24px;
    padding: 64px 40px;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 16px 48px rgba(11, 122, 112, 0.2);
}

.cta-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.06) 0%, transparent 70%);
    pointer-events: none;
}

.cta-card h3 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 800;
    font-size: clamp(1.5rem, 3vw, 2rem);
    letter-spacing: -0.02em;
    margin-bottom: 12px;
    position: relative;
}

.cta-card p {
    font-size: 1rem;
    opacity: 0.85;
    max-width: 480px;
    margin: 0 auto 32px;
    position: relative;
}

.btn-cta-primary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 32px;
    background: white;
    color: #0B7A70;
    border: none;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    position: relative;
}

.btn-cta-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    color: #0B7A70;
}

.btn-cta-secondary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 32px;
    background: transparent;
    color: white;
    border: 1.5px solid rgba(255, 255, 255, 0.35);
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.95rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s ease;
    position: relative;
}

.btn-cta-secondary:hover {
    border-color: white;
    background: rgba(255, 255, 255, 0.1);
    color: white;
}

/* ================================================================
   FOOTER
   ================================================================ */
.ybt-home-footer {
    padding: 32px 0;
    text-align: center;
    border-top: 1px solid #E2E8F0;
}

.ybt-home-footer p {
    font-size: 0.82rem;
    color: #64748B;
    margin: 0;
}

.ybt-home-footer a {
    color: #0B7A70;
    text-decoration: none;
    font-weight: 600;
}

.ybt-home-footer a:hover {
    color: #064E3B;
}

/* ================================================================
   RESPONSIVE
   ================================================================ */
@media (max-width: 768px) {
    .ybt-home-hero {
        padding: 48px 0 40px;
        min-height: auto;
    }
    .hero-title {
        font-size: 2rem;
    }
    .rate-card {
        padding: 32px 24px;
    }
    .rate-value {
        font-size: 2.5rem;
    }
    .pipeline-step::after {
        display: none;
    }
    .cta-card {
        padding: 40px 24px;
    }
}
</style>

<a href="#main-content" class="ybt-skip-link">Skip to main content</a>
<main id="main-content">
<div class="ybt-dashboard-enhanced">

    <!-- ================================================================
         HERO SECTION
         ================================================================ -->
    <section class="ybt-home-hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div style="margin-bottom: 20px;">
                        <img src="<?php echo ybt_get_logo_url(); ?>" alt="YBT Packer Service" style="max-height: 48px;">
                    </div>
                    <div class="hero-badge">
                        <i class="fas fa-circle" style="font-size: 5px; color: #10B981;" aria-hidden="true"></i>
                        Trusted by 10,000+ customers
                    </div>
                    <h1 class="hero-title">
                        Ship from China<br>
                        <span class="accent">without the hassle</span>
                    </h1>
                    <p class="hero-subtitle">
                        We receive, consolidate, and forward your packages from Chinese warehouses — at a fraction of the cost.
                    </p>
                    <div class="hero-actions">
                        <?php if (!is_user_logged_in()): ?>
                        <a href="<?php echo home_url('/register/'); ?>" class="btn-hero-primary" aria-label="Create a free account">
                            <i class="fas fa-arrow-right" aria-hidden="true"></i> Get Started Free
                        </a>
                        <a href="<?php echo home_url('/login/'); ?>" class="btn-hero-secondary" aria-label="Sign in to your account">
                            <i class="fas fa-sign-in-alt" aria-hidden="true"></i> Login
                        </a>
                        <?php else: ?>
                        <a href="<?php echo home_url('/dashboard/'); ?>" class="btn-hero-primary" aria-label="Go to your dashboard">
                            <i class="fas fa-tachometer-alt" aria-hidden="true"></i> Go to Dashboard
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image-wrapper">
                        <img src="<?php echo plugin_dir_url(dirname(__FILE__)); ?>assets/images/repacking-process.webp" alt="Package Repacking Process" width="600" height="340" loading="lazy" decoding="async">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         RATE CARD
         ================================================================ -->
    <section class="rate-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="rate-card">
                        <div class="rate-label">Transparent Pricing</div>
                        <div class="rate-value">
                            <?php echo esc_html($rate_per_kg); ?> <span>Yuan / kg</span>
                        </div>
                        <p class="rate-desc">Competitive rates for package consolidation and international forwarding</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         SERVICES
         ================================================================ -->
    <section style="padding: 80px 0;">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow"><i class="fas fa-cube"></i> What We Do</div>
                <h2 class="section-title">End-to-end package handling</h2>
                <p class="section-subtitle">From Chinese warehouses to your doorstep — we handle every step</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="service-card" style="--card-accent: #0B7A70;">
                        <div class="service-icon" style="background: linear-gradient(135deg, #0B7A70, #0D9488);">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <h5>Receiving</h5>
                        <p>We receive your packages from Chinese online stores and store them securely</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="service-card" style="--card-accent: #D4A843;">
                        <div class="service-icon" style="background: linear-gradient(135deg, #D4A843, #B8942E);">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <h5>Consolidation</h5>
                        <p>Combine multiple packages into one shipment to save on international shipping</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="service-card" style="--card-accent: #3B82F6;">
                        <div class="service-icon" style="background: linear-gradient(135deg, #3B82F6, #1D4ED8);">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <h5>Forwarding</h5>
                        <p>We send your consolidated packages to your chosen logistics company</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="service-card" style="--card-accent: #8B5CF6;">
                        <div class="service-icon" style="background: linear-gradient(135deg, #8B5CF6, #6D28D9);">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h5>Tracking</h5>
                        <p>Real-time tracking from arrival to delivery with our comprehensive system</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         HOW IT WORKS — Pipeline
         ================================================================ -->
    <section class="pipeline-section">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow"><i class="fas fa-route"></i> How It Works</div>
                <h2 class="section-title">Four simple steps to your door</h2>
                <p class="section-subtitle">From signup to delivery — a seamless journey</p>
            </div>
            <div class="row">
                <div class="col-md-6 col-lg-3">
                    <div class="pipeline-step">
                        <div class="pipeline-number">1</div>
                        <h5>Create Account</h5>
                        <p>Sign up and add your tracking numbers when you shop online</p>
                        <a href="<?php echo home_url('/register/'); ?>" class="pipeline-link">Register Now <i class="fas fa-arrow-right" style="font-size: 0.65rem;"></i></a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="pipeline-step">
                        <div class="pipeline-number">2</div>
                        <h5>Add Tracking</h5>
                        <p>Add your tracking numbers and we'll monitor arrivals for you</p>
                        <a href="<?php echo home_url('/add-tracking/'); ?>" class="pipeline-link">Add Tracking <i class="fas fa-arrow-right" style="font-size: 0.65rem;"></i></a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="pipeline-step">
                        <div class="pipeline-number">3</div>
                        <h5>Request Packing</h5>
                        <p>When ready, request packing and provide your shipping address</p>
                        <a href="<?php echo home_url('/received/'); ?>" class="pipeline-link">Request Packing <i class="fas fa-arrow-right" style="font-size: 0.65rem;"></i></a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="pipeline-step">
                        <div class="pipeline-number">4</div>
                        <h5>Track & Receive</h5>
                        <p>Monitor packing progress until delivery to your address</p>
                        <a href="<?php echo home_url('/packed/'); ?>" class="pipeline-link">Track Shipments <i class="fas fa-arrow-right" style="font-size: 0.65rem;"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         WHY CHOOSE US
         ================================================================ -->
    <section style="padding: 80px 0;">
        <div class="container">
            <div class="section-header">
                <div class="section-eyebrow"><i class="fas fa-star"></i> Why Choose Us</div>
                <h2 class="section-title">Built for reliability</h2>
                <p class="section-subtitle">Everything you need for seamless China-to-world shipping</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon" style="color: #0B7A70;"><i class="fas fa-shield-alt"></i></div>
                        <h5>Secure Storage</h5>
                        <p>Your packages are stored safely in our monitored warehouse</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon" style="color: #D4A843;"><i class="fas fa-piggy-bank"></i></div>
                        <h5>Cost Savings</h5>
                        <p>Save up to 70% on shipping costs through consolidation</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon" style="color: #3B82F6;"><i class="fas fa-rocket"></i></div>
                        <h5>Fast Processing</h5>
                        <p>Quick turnaround times for packing and forwarding</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon" style="color: #8B5CF6;"><i class="fas fa-headset"></i></div>
                        <h5>24/7 Support</h5>
                        <p>Dedicated support team to help with any questions</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         CTA
         ================================================================ -->
    <section style="padding: 0 0 80px;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <?php if (!is_user_logged_in()): ?>
                    <div class="cta-card">
                        <h3>Ready to get started?</h3>
                        <p>Join thousands of customers who trust YBT Packer Service for their shipping needs</p>
                        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; position: relative;">
                            <a href="<?php echo home_url('/register/'); ?>" class="btn-cta-primary">
                                <i class="fas fa-user-plus"></i> Create Free Account
                            </a>
                            <a href="<?php echo home_url('/anonymous/'); ?>" class="btn-cta-secondary">
                                <i class="fas fa-search"></i> Track Package
                            </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="cta-card">
                        <h3>Welcome back!</h3>
                        <p>Manage your packages and track shipments from your dashboard</p>
                        <div style="position: relative;">
                            <a href="<?php echo home_url('/dashboard/'); ?>" class="btn-cta-primary">
                                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

</div>

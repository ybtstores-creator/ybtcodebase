<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) wp_die('Access denied');
?>

<div class="wrap ybt-admin-wrapper ybt-smart-dashboard">
    <!-- Glassmorphism Hero Header -->
    <div class="ybt-hero-header">
        <div class="ybt-hero-header__content">
            <i class="fas fa-tachometer-alt ybt-hero-header__icon"></i>
            <h1 class="ybt-hero-header__title">Smart Dashboard</h1>
            <p class="ybt-hero-header__subtitle">Intelligent insights and analytics at a glance</p>
        </div>
    </div>

    <!-- Smart Notifications Panel -->
    <div class="ybt-notifications-panel ybt-glass-card" id="smart-notifications">
        <h2><i class="dashicons dashicons-bell"></i> Smart Alerts</h2>
        <div id="notifications-container">
            <div class="loading">Loading smart notifications...</div>
        </div>
    </div>

    <!-- AI Insights Grid -->
    <div class="ybt-insights-grid">
        <!-- Predictive Analytics -->
        <div class="insight-card ybt-glass-card predictive">
            <h3><i class="dashicons dashicons-chart-line"></i> Predictive Insights</h3>
            <div id="predictive-content">
                <div class="metric">
                    <span class="label">Next Week Prediction:</span>
                    <span class="value" id="next-week-prediction">-</span>
                </div>
                <div class="metric">
                    <span class="label">Growth Trend:</span>
                    <span class="value trend" id="growth-trend">-</span>
                </div>
                <div class="metric">
                    <span class="label">Peak Hours:</span>
                    <span class="value" id="peak-hours">-</span>
                </div>
            </div>
        </div>

        <!-- Performance Monitor -->
        <div class="insight-card ybt-glass-card performance">
            <h3><i class="dashicons dashicons-performance"></i> System Health</h3>
            <div id="performance-content">
                <div class="health-indicator">
                    <span class="label">Database:</span>
                    <span class="status" id="db-status">-</span>
                </div>
                <div class="health-indicator">
                    <span class="label">Memory:</span>
                    <span class="status" id="memory-status">-</span>
                </div>
                <div class="health-indicator">
                    <span class="label">Efficiency:</span>
                    <span class="status" id="efficiency-status">-</span>
                </div>
            </div>
        </div>

        <!-- Smart Recommendations -->
        <div class="insight-card ybt-glass-card recommendations">
            <h3><i class="dashicons dashicons-lightbulb"></i> Smart Recommendations</h3>
            <div id="recommendations-content">
                <div class="loading">Analyzing patterns...</div>
            </div>
        </div>

        <!-- Advanced Search -->
        <div class="insight-card ybt-glass-card search">
            <h3><i class="dashicons dashicons-search"></i> Smart Search</h3>
            <div class="search-container">
                <input type="text" id="smart-search" placeholder="Search with AI assistance..." />
                <div id="search-suggestions"></div>
                <div id="search-results"></div>
            </div>
        </div>
    </div>

    <!-- Auto-Optimization Panel -->
    <div class="optimization-panel ybt-glass-card">
        <h2><i class="dashicons dashicons-admin-tools"></i> Auto-Optimization</h2>
        <div class="optimization-controls">
            <button class="button button-primary" id="run-optimization">
                <i class="dashicons dashicons-update"></i> Run Smart Optimization
            </button>
            <button class="button" id="schedule-optimization">
                <i class="dashicons dashicons-clock"></i> Schedule Auto-Optimization
            </button>
            <div id="optimization-results"></div>
        </div>
    </div>

    <!-- Real-time Analytics Chart -->
    <div class="analytics-chart-container ybt-glass-card">
        <h2><i class="dashicons dashicons-chart-bar"></i> Real-time Analytics</h2>
        <canvas id="smart-analytics-chart"></canvas>
    </div>
</div>

<style>
.ybt-smart-dashboard {
    background: var(--ybt-smart-bg-gradient);
    padding: 0;
    min-height: 100vh;
}

.ybt-smart-dashboard h2 {
    color: var(--ybt-text-primary);
    font-weight: 700;
    margin: 0 0 16px 0;
}

/* Glassmorphism Card Base */
.ybt-glass-card {
    background: var(--ybt-glass-bg);
    backdrop-filter: var(--ybt-glass-blur);
    -webkit-backdrop-filter: var(--ybt-glass-blur);
    border: var(--ybt-smart-border);
    border-radius: var(--ybt-radius);
    box-shadow: var(--ybt-glass-shadow);
    transition: var(--ybt-transition);
}

.ybt-glass-card:hover {
    box-shadow: 0 12px 40px rgba(11, 122, 112, 0.18);
    border-color: rgba(11, 122, 112, 0.3);
}

/* Hero Header */
.ybt-hero-header {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%);
    padding: 40px 30px 32px;
    margin: 0 -20px 28px;
    position: relative;
    overflow: hidden;
}

.ybt-hero-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-header::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 10%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(212, 168, 67, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-header__content {
    position: relative;
    z-index: 1;
    max-width: 800px;
}

.ybt-hero-header__icon {
    font-size: 36px;
    color: rgba(255, 255, 255, 0.9);
    margin-bottom: 12px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.15));
}

.ybt-hero-header__title {
    color: var(--ybt-text-inverse) !important;
    font-size: 32px;
    font-weight: 800;
    margin: 0 0 6px 0;
    text-shadow: 0 2px 8px rgba(0,0,0,0.12);
    letter-spacing: -0.5px;
}

.ybt-hero-header__subtitle {
    color: rgba(255, 255, 255, 0.85);
    font-size: 15px;
    margin: 0;
    font-weight: 400;
}

/* Notifications Panel */
.ybt-notifications-panel {
    padding: 24px;
    margin-bottom: 24px;
}

.ybt-notifications-panel h2 {
    display: flex;
    align-items: center;
    gap: 8px;
}

.ybt-notifications-panel h2 .dashicons {
    color: var(--ybt-gold);
}

/* Insights Grid */
.ybt-insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.insight-card {
    padding: 24px;
    transition: var(--ybt-transition);
    position: relative;
    overflow: hidden;
}

.insight-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: var(--ybt-radius) var(--ybt-radius) 0 0;
}

.insight-card:hover {
    transform: translateY(-4px);
}

.insight-card h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 16px 0;
    color: var(--ybt-text-primary);
    font-size: 16px;
    font-weight: 700;
}

.insight-card h3 .dashicons {
    font-size: 20px;
    width: 20px;
    height: 20px;
}

.insight-card.predictive::before { background: var(--ybt-primary); }
.insight-card.predictive h3 .dashicons { color: var(--ybt-primary); }

.insight-card.performance::before { background: var(--ybt-success); }
.insight-card.performance h3 .dashicons { color: var(--ybt-success); }

.insight-card.recommendations::before { background: var(--ybt-gold); }
.insight-card.recommendations h3 .dashicons { color: var(--ybt-gold); }

.insight-card.search::before { background: var(--ybt-cyan); }
.insight-card.search h3 .dashicons { color: var(--ybt-cyan); }

.metric, .health-indicator {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid rgba(11, 122, 112, 0.08);
}

.metric:last-child, .health-indicator:last-child {
    border-bottom: none;
}

.metric .label, .health-indicator .label {
    color: var(--ybt-text-muted);
    font-size: 13px;
    font-weight: 500;
}

.metric .value, .health-indicator .status {
    font-weight: 700;
    font-size: 14px;
}

.value.trend.increasing { color: var(--ybt-success); }
.value.trend.decreasing { color: var(--ybt-danger); }
.value.trend.stable { color: var(--ybt-gold); }

.status.good { color: var(--ybt-success); font-weight: 700; }
.status.warning { color: var(--ybt-gold); font-weight: 700; }
.status.critical { color: var(--ybt-danger); font-weight: 700; }

/* Notifications */
.notification {
    padding: 14px 16px;
    margin: 8px 0;
    border-radius: var(--ybt-radius-xs);
    border-left: 4px solid;
    font-size: 13px;
    line-height: 1.5;
}

.notification.warning {
    background: rgba(212, 168, 67, 0.1);
    border-color: var(--ybt-gold);
}

.notification.info {
    background: rgba(8, 145, 178, 0.08);
    border-color: var(--ybt-cyan);
}

.notification.success {
    background: rgba(0, 163, 42, 0.08);
    border-color: var(--ybt-success);
}

/* Search */
.search-container {
    position: relative;
}

#smart-search {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid var(--ybt-border);
    border-radius: var(--ybt-radius-sm);
    background: rgba(255, 255, 255, 0.6);
    font-size: 14px;
    transition: var(--ybt-transition);
    outline: none;
    box-sizing: border-box;
}

#smart-search:focus {
    border-color: var(--ybt-primary);
    box-shadow: 0 0 0 3px rgba(11, 122, 112, 0.12);
    background: rgba(255, 255, 255, 0.85);
}

#search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: var(--ybt-smart-border);
    border-top: none;
    border-radius: 0 0 var(--ybt-radius-sm) var(--ybt-radius-sm);
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
    box-shadow: 0 8px 24px rgba(11, 122, 112, 0.12);
}

.suggestion-item {
    padding: 10px 14px;
    cursor: pointer;
    font-size: 13px;
    transition: var(--ybt-transition);
    border-bottom: 1px solid rgba(11, 122, 112, 0.06);
}

.suggestion-item:hover {
    background: rgba(11, 122, 112, 0.08);
    color: var(--ybt-primary);
}

/* Optimization Panel */
.optimization-panel {
    padding: 24px;
    margin-bottom: 24px;
}

.optimization-panel h2 {
    display: flex;
    align-items: center;
    gap: 8px;
}

.optimization-panel h2 .dashicons {
    color: var(--ybt-primary);
}

.optimization-controls {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.optimization-controls .button-primary {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%);
    border: none;
    color: #fff;
    font-weight: 600;
    border-radius: var(--ybt-radius-xs);
    padding: 10px 20px;
    transition: var(--ybt-transition);
    box-shadow: 0 4px 14px rgba(11, 122, 112, 0.3);
}

.optimization-controls .button-primary:hover {
    box-shadow: 0 6px 20px rgba(11, 122, 112, 0.4);
    transform: translateY(-1px);
}

.optimization-controls .button {
    background: rgba(255, 255, 255, 0.7);
    border: 1px solid var(--ybt-border);
    border-radius: var(--ybt-radius-xs);
    padding: 10px 20px;
    transition: var(--ybt-transition);
}

.optimization-controls .button:hover {
    background: rgba(255, 255, 255, 0.9);
    border-color: var(--ybt-primary);
}

/* Analytics Chart */
.analytics-chart-container {
    padding: 24px;
    margin-bottom: 24px;
}

.analytics-chart-container h2 {
    display: flex;
    align-items: center;
    gap: 8px;
}

.analytics-chart-container h2 .dashicons {
    color: var(--ybt-cyan);
}

#smart-analytics-chart {
    width: 100%;
    height: 300px;
}

/* Loading State */
.loading {
    text-align: center;
    color: var(--ybt-text-muted);
    font-style: italic;
    padding: 20px;
    font-size: 13px;
}

/* Recommendations */
.recommendation-item {
    padding: 14px 16px;
    margin: 8px 0;
    background: var(--ybt-bg-elevated);
    border-radius: var(--ybt-radius-xs);
    border-left: 3px solid;
    font-size: 13px;
    line-height: 1.5;
    transition: var(--ybt-transition);
}

.recommendation-item:hover {
    background: rgba(255, 255, 255, 0.6);
}

.recommendation-item.high { border-color: var(--ybt-danger); }
.recommendation-item.medium { border-color: var(--ybt-gold); }
.recommendation-item.low { border-color: var(--ybt-primary); }

.recommendation-title {
    font-weight: 700;
    margin-bottom: 4px;
    color: var(--ybt-text-primary);
}

.recommendation-action {
    color: var(--ybt-text-muted);
    font-size: 0.9em;
    margin-top: 4px;
}

/* Search Results */
.search-result {
    padding: 10px 0;
    border-bottom: 1px solid rgba(11, 122, 112, 0.08);
    font-size: 13px;
}

.search-result:last-child {
    border-bottom: none;
}

.match-type {
    color: var(--ybt-text-muted);
    font-size: 12px;
    margin-left: 4px;
}

/* WordPress Admin Overrides */
.ybt-smart-dashboard .page-title-action,
.ybt-smart-dashboard .wp-heading-inline {
    display: none;
}

.ybt-smart-dashboard .updated,
.ybt-smart-dashboard .error {
    background: var(--ybt-glass-bg);
    backdrop-filter: var(--ybt-glass-blur);
    border: var(--ybt-smart-border);
    border-radius: var(--ybt-radius-sm);
    box-shadow: var(--ybt-glass-shadow);
}

@media (max-width: 782px) {
    .ybt-hero-header {
        padding: 28px 20px 24px;
        margin: 0 -16px 20px;
    }
    .ybt-hero-header__title { font-size: 24px; }
    .ybt-hero-header__subtitle { font-size: 13px; }
    .ybt-insights-grid { grid-template-columns: 1fr; gap: 16px; }
    .optimization-controls { flex-direction: column; align-items: stretch; }
}
</style>

<!-- JS extracted to admin-page-smart-dashboard.js and enqueued via wp_enqueue_script -->

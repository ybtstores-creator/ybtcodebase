<?php
if (!defined('ABSPATH')) exit;

/**
 * Analytics Dashboard Template — Glassmorphism Design
 */
?>
<div class="wrap ybt-admin-wrapper">
    <div style="background: var(--ybt-gradient-hero); border-radius: var(--ybt-radius-xl); padding: 40px 48px; margin-bottom: var(--ybt-space-6); color: white; position: relative; overflow: hidden; box-shadow: var(--ybt-shadow-colored);">
        <div style="position: absolute; top: -40px; right: -40px; width: 200px; height: 200px; background: rgba(255,255,255,0.08); border-radius: 50%;"></div>
        <div style="position: absolute; bottom: -60px; left: 30%; width: 300px; height: 300px; background: rgba(255,255,255,0.04); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; gap: 16px; position: relative; z-index: 1;">
            <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: var(--ybt-radius-lg); display: flex; align-items: center; justify-content: center; font-size: 24px; border: 1px solid rgba(255,255,255,0.2);">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <h1 style="margin: 0; font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.03em;">Analytics Dashboard</h1>
                <p style="margin: 4px 0 0; font-size: 14px; opacity: 0.85;">Real-time insights into your parcel operations</p>
            </div>
        </div>
    </div>

    <div id="analytics-loading" style="text-align:center;padding:50px;">
        <div class="spinner is-active" style="float:none;margin-bottom:10px;"></div>
        <p>Loading analytics data...</p>
    </div>

    <div id="analytics-content" style="display:none;">
        <div class="ybt-analytics-grid ybt-stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin:20px 0;">
            <div class="ybt-stat-card" style="border-left: 4px solid var(--ybt-primary);">
                <div class="ybt-stat-icon primary"><i class="fas fa-users"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Total Users</div>
                    <p class="ybt-stat-value" id="stat-users" style="color: var(--ybt-primary);">0</p>
                </div>
            </div>
            <div class="ybt-stat-card" style="border-left: 4px solid var(--ybt-success);">
                <div class="ybt-stat-icon success"><i class="fas fa-box"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Total Parcels</div>
                    <p class="ybt-stat-value" id="stat-parcels" style="color: var(--ybt-success);">0</p>
                </div>
            </div>
            <div class="ybt-stat-card" style="border-left: 4px solid var(--ybt-danger);">
                <div class="ybt-stat-icon danger"><i class="fas fa-exclamation-circle"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Not Received</div>
                    <p class="ybt-stat-value" id="stat-not-received" style="color: var(--ybt-danger);">0</p>
                </div>
            </div>
            <div class="ybt-stat-card" style="border-left: 4px solid var(--ybt-warning);">
                <div class="ybt-stat-icon warning"><i class="fas fa-inbox"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Received</div>
                    <p class="ybt-stat-value" id="stat-received" style="color: var(--ybt-warning);">0</p>
                </div>
            </div>
            <div class="ybt-stat-card" style="border-left: 4px solid #8B5CF6;">
                <div class="ybt-stat-icon indigo"><i class="fas fa-box-open"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Packed</div>
                    <p class="ybt-stat-value" id="stat-packed" style="color: #8B5CF6;">0</p>
                </div>
            </div>
            <div class="ybt-stat-card" style="border-left: 4px solid var(--ybt-success);">
                <div class="ybt-stat-icon success"><i class="fas fa-check-circle"></i></div>
                <div class="ybt-stat-content">
                    <div class="ybt-stat-label">Completed</div>
                    <p class="ybt-stat-value" id="stat-completed" style="color: var(--ybt-success);">0</p>
                </div>
            </div>
        </div>

        <div class="ybt-grid ybt-grid-responsive" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin:20px 0;">
            <div class="ybt-card">
                <div class="ybt-card-header">
                    <span class="ybt-card-title"><i class="fas fa-clock"></i> Recent Activity</span>
                </div>
                <div class="ybt-card-body">
                    <ul class="ybt-list">
                        <li class="ybt-list-item">Today: <strong id="stat-today">0</strong> parcels</li>
                        <li class="ybt-list-item">This Week: <strong id="stat-week">0</strong> parcels</li>
                        <li class="ybt-list-item" style="border-bottom: none;">This Month: <strong id="stat-month">0</strong> parcels</li>
                    </ul>
                </div>
            </div>

            <div class="ybt-card">
                <div class="ybt-card-header">
                    <span class="ybt-card-title"><i class="fas fa-trophy"></i> Top Users</span>
                </div>
                <div class="ybt-card-body">
                    <div id="top-users-list"></div>
                </div>
            </div>
        </div>

        <div class="ybt-card" style="margin:20px 0;">
            <div class="ybt-card-header">
                <span class="ybt-card-title"><i class="fas fa-chart-bar"></i> Performance Metrics</span>
            </div>
            <div class="ybt-card-body">
                <div style="height:300px;position:relative;">
                    <canvas id="performance-chart"></canvas>
                </div>
            </div>
        </div>

        <div class="ybt-card" style="margin:20px 0;">
            <div class="ybt-card-header">
                <span class="ybt-card-title"><i class="fas fa-bolt"></i> Quick Actions</span>
            </div>
            <div class="ybt-card-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
                <button class="ybt-btn ybt-btn-primary" id="auto-update-old"><i class="fas fa-sync-alt"></i> Auto-Update Old Parcels</button>
                <button class="ybt-btn ybt-btn-secondary" id="send-reminders"><i class="fas fa-bell"></i> Send Pending Reminders</button>
                <button class="ybt-btn ybt-btn-gold" id="generate-report"><i class="fas fa-file-pdf"></i> Generate Monthly Report</button>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js loaded via wp_enqueue_script -->
<!-- JS extracted to admin-page-analytics.js and enqueued via wp_enqueue_script -->

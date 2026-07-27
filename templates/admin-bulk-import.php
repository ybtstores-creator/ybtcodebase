<?php
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}
?>

<style>
.ybt-admin-wrapper {
    margin: var(--ybt-space-5);
}

.ybt-hero-header {
    background: var(--ybt-gradient-header);
    border-radius: var(--ybt-radius-lg);
    padding: var(--ybt-space-8) var(--ybt-space-10);
    margin-bottom: var(--ybt-space-7);
    display: flex;
    align-items: center;
    gap: var(--ybt-space-5);
    box-shadow: var(--ybt-shadow-primary);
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
    bottom: -60%;
    left: -10%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(212,168,67,0.1) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-icon {
    width: 60px;
    height: 60px;
    background: var(--ybt-glass-bg-light);
    backdrop-filter: blur(10px);
    border-radius: var(--ybt-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.3);
    flex-shrink: 0;
}

.ybt-hero-text h1 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #fff;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.ybt-hero-text p {
    margin: 4px 0 0;
    font-size: 14px;
    color: rgba(255, 255, 255, 0.85);
}

.ybt-glass-card {
    background: var(--ybt-glass-bg) !important;
    backdrop-filter: var(--ybt-glass-blur);
    -webkit-backdrop-filter: var(--ybt-glass-blur);
    border: 1px solid var(--ybt-glass-border-strong) !important;
    border-radius: var(--ybt-radius) !important;
    box-shadow: var(--ybt-shadow-glass) !important;
    margin-bottom: var(--ybt-space-6);
    overflow: hidden;
}

.ybt-glass-card .card-header {
    background: var(--ybt-gradient-primary) !important;
    color: var(--ybt-text-inverse) !important;
    border-radius: var(--ybt-radius) var(--ybt-radius) 0 0 !important;
    padding: var(--ybt-space-4) var(--ybt-space-6) !important;
}

.ybt-glass-card .card-header h3 {
    margin: 0 !important;
    font-size: 1.15rem !important;
    font-weight: 600 !important;
    color: #fff !important;
}

.ybt-glass-card .card-body {
    padding: var(--ybt-space-6) !important;
}

.ybt-glass-card .form-table th {
    color: var(--ybt-text-primary);
    font-weight: 600;
    padding: var(--ybt-space-4) var(--ybt-space-3) var(--ybt-space-4) 0 !important;
    border-bottom: 1px solid var(--ybt-primary-muted) !important;
}

.ybt-glass-card .form-table td {
    padding: var(--ybt-space-4) 0 var(--ybt-space-4) var(--ybt-space-3) !important;
    border-bottom: 1px solid rgba(11, 122, 112, 0.08) !important;
}

.csv-tips {
    background: var(--ybt-primary-muted) !important;
    padding: var(--ybt-space-5) !important;
    border-radius: var(--ybt-radius-sm) !important;
    margin-top: var(--ybt-space-5) !important;
    border-left: 4px solid var(--ybt-primary);
}

.csv-tips h4 {
    color: var(--ybt-primary) !important;
    margin-top: 0 !important;
    font-weight: 600;
}

.progress-bar {
    width: 100%;
    height: 22px;
    background: var(--ybt-primary-muted);
    border-radius: 11px;
    overflow: hidden;
    margin: var(--ybt-space-3) 0;
    border: 1px solid rgba(11, 122, 112, 0.15);
}

.progress-fill {
    height: 100%;
    background: linear-gradient(135deg, var(--ybt-primary), var(--ybt-gold)) !important;
    transition: width 0.3s ease;
    border-radius: 11px;
}

#progress-text {
    text-align: center;
    font-weight: 600;
    color: var(--ybt-text-muted);
}

pre {
    background: rgba(30, 41, 59, 0.06) !important;
    padding: var(--ybt-space-4) !important;
    border-radius: var(--ybt-radius-sm) !important;
    font-size: 12px !important;
    overflow-x: auto;
    border: 1px solid rgba(11, 122, 112, 0.1);
    color: var(--ybt-text-primary);
}

.row {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -12px;
}

.col-md-4, .col-md-8, .col-md-12 {
    padding: 0 12px;
}

.col-md-4 {
    flex: 0 0 33.333333%;
    max-width: 33.333333%;
}

.col-md-8 {
    flex: 0 0 66.666667%;
    max-width: 66.666667%;
}

.col-md-12 {
    flex: 0 0 100%;
    max-width: 100%;
}

.mt-4 {
    margin-top: 1.5rem;
}

.button-primary {
    background: var(--ybt-gradient-header) !important;
    border-color: var(--ybt-primary) !important;
    color: var(--ybt-text-inverse) !important;
    border-radius: var(--ybt-radius-sm) !important;
    padding: var(--ybt-space-2) var(--ybt-space-6) !important;
    font-weight: 600 !important;
    box-shadow: var(--ybt-shadow-primary) !important;
    transition: var(--ybt-transition-fast) !important;
}

.button-primary:hover {
    box-shadow: var(--ybt-shadow-colored) !important;
    transform: translateY(-1px) !important;
}

.notice-success {
    border-left-color: var(--ybt-primary) !important;
}

.notice-error {
    border-left-color: #ef4444 !important;
}

.text-danger {
    color: #ef4444 !important;
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-hero-header">
        <div class="ybt-hero-icon">
            <i class="fas fa-file-import"></i>
        </div>
        <div class="ybt-hero-text">
            <h1>Bulk Import</h1>
            <p>Import tracking numbers from CSV files in bulk</p>
        </div>
    </div>

    <div class="ybt-admin-container">
        <div class="row">
            <div class="col-md-8">
                <div class="ybt-glass-card card">
                    <div class="card-header">
                        <h3><i class="fas fa-cloud-upload-alt" style="margin-right:8px;"></i>Upload CSV File</h3>
                    </div>
                    <div class="card-body">
                        <form id="bulk-import-form" enctype="multipart/form-data">
                            <table class="form-table">
                                <tr>
                                    <th scope="row">CSV File</th>
                                    <td>
                                        <input type="file" id="csv-file" accept=".csv" required>
                                        <p class="description">
                                            Upload a CSV file with tracking numbers.
                                            <a href="#" id="download-template" style="color: var(--ybt-primary); font-weight: 500;">Download template</a>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Import Status</th>
                                    <td>
                                        <select id="import-status">
                                            <option value="not_received">Not Received</option>
                                            <option value="received">Received</option>
                                        </select>
                                        <p class="description">Set the initial status for imported tracking numbers</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Options</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" id="skip-duplicates" checked>
                                            Skip duplicate tracking numbers
                                        </label>
                                        <br>
                                        <label>
                                            <input type="checkbox" id="auto-assign-users">
                                            Auto-assign to users if username matches
                                        </label>
                                    </td>
                                </tr>
                            </table>

                            <p class="submit">
                                <button type="submit" class="button-primary">
                                    <i class="fas fa-upload" style="margin-right:6px;"></i>Import Tracking Numbers
                                </button>
                            </p>
                        </form>

                        <div id="import-progress" style="display: none;">
                            <h4 style="color: var(--ybt-text-primary); font-weight: 600;">Import Progress</h4>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 0%"></div>
                            </div>
                            <div id="progress-text">Preparing import...</div>
                        </div>

                        <div id="import-results" style="display: none;">
                            <h4 style="color: var(--ybt-text-primary); font-weight: 600;">Import Results</h4>
                            <div id="results-content"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="ybt-glass-card card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle" style="margin-right:8px;"></i>CSV Format Guide</h3>
                    </div>
                    <div class="card-body">
                        <h4 style="color: var(--ybt-text-primary); font-weight: 600;">Required Columns:</h4>
                        <ul>
                            <li><strong>tracking_number</strong> - The tracking number</li>
                        </ul>

                        <h4 style="color: var(--ybt-text-primary); font-weight: 600;">Optional Columns:</h4>
                        <ul>
                            <li><strong>username</strong> - WordPress username</li>
                            <li><strong>status</strong> - not_received, received, packed, completed</li>
                            <li><strong>description</strong> - Parcel description</li>
                        </ul>

                        <h4 style="color: var(--ybt-text-primary); font-weight: 600;">Example CSV:</h4>
                        <pre>tracking_number,username,status,description
ABC123456789,john_doe,received,iPhone case
DEF987654321,jane_smith,not_received,Running shoes
GHI456789123,,received,Anonymous parcel</pre>

                        <div class="csv-tips">
                            <h4><i class="fas fa-lightbulb" style="margin-right:4px;"></i>Tips:</h4>
                            <ul>
                                <li>First row should contain column headers</li>
                                <li>Use commas to separate values</li>
                                <li>Leave username empty for anonymous parcels</li>
                                <li>Maximum 1000 rows per import</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="ybt-glass-card card">
                    <div class="card-header">
                        <h3><i class="fas fa-history" style="margin-right:8px;"></i>Recent Imports</h3>
                    </div>
                    <div class="card-body">
                        <div id="recent-imports">
                            <p>Loading recent imports...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS extracted to admin-page-bulk-import.js and enqueued via wp_enqueue_script -->

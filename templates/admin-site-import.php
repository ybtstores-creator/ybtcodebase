<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<style>
.ybt-admin-wrapper {
    max-width: 900px;
    margin: 0 auto;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.ybt-admin-wrapper h1,
.ybt-admin-wrapper h2,
.ybt-admin-wrapper h3 {
    color: var(--ybt-text-primary);
}

.ybt-glass-hero {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%);
    border-radius: var(--ybt-radius);
    padding: 40px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 8px 32px rgba(11, 122, 112, 0.3);
    position: relative;
    overflow: hidden;
}

.ybt-glass-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-glass-hero::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -10%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(212, 168, 67, 0.2) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.ybt-hero-icon {
    width: 64px;
    height: 64px;
    background: var(--ybt-glass-bg);
    border-radius: var(--ybt-radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: var(--ybt-primary);
    box-shadow: var(--ybt-glass-shadow);
    flex-shrink: 0;
    position: relative;
    z-index: 1;
    backdrop-filter: blur(10px);
    border: 1px solid var(--ybt-glass-border);
}

.ybt-hero-content {
    position: relative;
    z-index: 1;
}

.ybt-hero-content h1 {
    margin: 0 0 6px 0;
    font-size: 28px;
    font-weight: 700;
    color: #fff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.ybt-hero-content p {
    margin: 0;
    font-size: 15px;
    color: rgba(255,255,255,0.9);
}

.ybt-admin-wrapper .card {
    background: var(--ybt-glass-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--ybt-glass-border);
    border-radius: var(--ybt-radius);
    padding: 28px;
    margin-bottom: 24px;
    box-shadow: var(--ybt-glass-shadow);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.ybt-admin-wrapper .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 40px rgba(11, 122, 112, 0.2);
}

.ybt-admin-wrapper .card h2,
.ybt-admin-wrapper .card h3 {
    margin-top: 0;
    color: var(--ybt-text-primary);
}

.ybt-admin-wrapper .card p {
    color: var(--ybt-text-secondary);
}

.ybt-admin-wrapper .form-table th {
    color: var(--ybt-text-primary);
    font-weight: 600;
}

.ybt-admin-wrapper .form-table td input[type="file"] {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(11, 122, 112, 0.3);
    border-radius: var(--ybt-radius-sm);
    padding: 10px 14px;
    transition: border-color 0.2s ease;
}

.ybt-admin-wrapper .form-table td input[type="file"]:focus {
    border-color: var(--ybt-primary);
    box-shadow: 0 0 0 3px rgba(11, 122, 112, 0.15);
    outline: none;
}

.ybt-admin-wrapper .form-table td .description {
    color: var(--ybt-text-secondary);
    font-style: italic;
    margin-top: 6px;
}

.ybt-admin-wrapper .button-primary {
    background: linear-gradient(135deg, var(--ybt-primary) 0%, var(--ybt-cyan) 100%) !important;
    border: none !important;
    border-radius: var(--ybt-radius-sm) !important;
    padding: 10px 24px !important;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(11, 122, 112, 0.3);
    transition: all 0.2s ease;
    text-shadow: none;
}

.ybt-admin-wrapper .button-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(11, 122, 112, 0.4);
}

.ybt-admin-wrapper .button-primary:active {
    transform: translateY(0);
}

.import-actions {
    margin-top: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
}

.ybt-admin-wrapper .card ol,
.ybt-admin-wrapper .card ul {
    margin-left: 20px;
    color: var(--ybt-text-secondary);
}

.ybt-admin-wrapper .card li {
    margin-bottom: 6px;
    line-height: 1.6;
}

.ybt-admin-wrapper .notice {
    border-radius: var(--ybt-radius-sm);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

.ybt-admin-wrapper .notice-warning {
    background: rgba(251, 191, 36, 0.15);
    border-color: var(--ybt-gold);
    color: var(--ybt-text-primary);
}

.ybt-admin-wrapper .notice-error {
    background: rgba(239, 68, 68, 0.1);
    border-color: #ef4444;
}

.ybt-admin-wrapper .notice-success {
    background: rgba(11, 122, 112, 0.1);
    border-color: var(--ybt-primary);
}

.ybt-admin-wrapper .notice-info {
    background: rgba(8, 145, 178, 0.1);
    border-color: var(--ybt-cyan);
}

@media (max-width: 600px) {
    .ybt-glass-hero {
        flex-direction: column;
        text-align: center;
        padding: 30px 20px;
    }

    .ybt-hero-content h1 {
        font-size: 22px;
    }
}
</style>

<div class="wrap ybt-admin-wrapper">
    <div class="ybt-glass-hero">
        <div class="ybt-hero-icon">
            <i class="fas fa-file-import"></i>
        </div>
        <div class="ybt-hero-content">
            <h1>Site Import</h1>
            <p>Import YBT Packer Service data from exported JSON files</p>
        </div>
    </div>

    <div class="card">
        <h2>Import Site Data</h2>
        <p>Import YBT Packer Service data from a previously exported JSON file.</p>

        <form id="import-form" enctype="multipart/form-data">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="import_file">Import File</label>
                    </th>
                    <td>
                        <input type="file" id="import_file" name="import_file" accept=".json" required>
                        <p class="description">Select a JSON export file from YBT Packer Service</p>
                    </td>
                </tr>
            </table>

            <div class="import-actions">
                <button type="submit" class="button button-primary">Import Data</button>
                <div id="import-status"></div>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Import Instructions</h3>
        <ol>
            <li>Select a JSON export file created by the YBT Site Export feature</li>
            <li>Click "Import Data" to begin the import process</li>
            <li>Wait for the import to complete - this may take a few moments</li>
            <li>Review the import results to ensure all data was imported correctly</li>
        </ol>

        <div class="notice notice-warning">
            <p><strong>Warning:</strong> Importing data will add to your existing data. It will not replace or delete existing records. If you want to replace all data, use the Reset Data feature first.</p>
        </div>
    </div>

    <div class="card">
        <h3>Import Safety</h3>
        <ul>
            <li>Always backup your current data before importing</li>
            <li>Test imports on a staging site first</li>
            <li>Verify the import file is from a trusted source</li>
            <li>Check that the file format matches YBT export format</li>
        </ul>
    </div>
</div>

<!-- JS extracted to admin-page-import.js and enqueued via wp_enqueue_script -->

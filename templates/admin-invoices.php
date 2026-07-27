<?php
/**
 * Admin Invoices Management Template
 * Lists all auto-generated invoices with filtering, actions, and detail view.
 *
 * @package YBT_Packer
 * @version 1.0
 */
if (!defined('ABSPATH')) exit;

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'ybt-packer'));
}

?>

<div class="wrap ybt-admin-wrapper">
    <!-- Glassmorphism Hero Header -->
    <div class="ybt-hero-header">
        <div class="ybt-hero-header__content">
            <div class="ybt-hero-header__icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h1 class="ybt-hero-header__title"><?php _e('Invoices', 'ybt-packer'); ?></h1>
            <p class="ybt-hero-header__subtitle"><?php _e('Manage and track all auto-generated invoices', 'ybt-packer'); ?></p>
        </div>
        <div class="ybt-hero-header__actions">
            <button id="refresh-invoices" class="ybt-hero-btn ybt-hero-btn--glass">
                <i class="fas fa-sync-alt"></i> <?php _e('Refresh', 'ybt-packer'); ?>
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="ybt-grid-4 mb-6" id="invoice-summary-cards">
        <div class="ybt-stat-card">
            <div class="ybt-stat-icon primary">
                <i class="fas fa-file-invoice"></i>
            </div>
            <div class="ybt-stat-content">
                <div class="ybt-stat-label"><?php _e('Total Invoices', 'ybt-packer'); ?></div>
                <div class="ybt-stat-value" id="stat-total">—</div>
            </div>
        </div>
        <div class="ybt-stat-card">
            <div class="ybt-stat-icon warning">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="ybt-stat-content">
                <div class="ybt-stat-label"><?php _e('Draft', 'ybt-packer'); ?></div>
                <div class="ybt-stat-value" id="stat-draft">—</div>
            </div>
        </div>
        <div class="ybt-stat-card">
            <div class="ybt-stat-icon info">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="ybt-stat-content">
                <div class="ybt-stat-label"><?php _e('Sent', 'ybt-packer'); ?></div>
                <div class="ybt-stat-value" id="stat-sent">—</div>
            </div>
        </div>
        <div class="ybt-stat-card">
            <div class="ybt-stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="ybt-stat-content">
                <div class="ybt-stat-label"><?php _e('Paid', 'ybt-packer'); ?></div>
                <div class="ybt-stat-value" id="stat-paid">—</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="glass-card mb-6">
        <div class="info-card-header">
            <span><i class="fas fa-filter me-2"></i><?php _e('Filters', 'ybt-packer'); ?></span>
        </div>
        <div class="info-card-body">
            <div class="ybt-grid-4" style="grid-template-columns: 1fr 2fr 1fr 1fr;">
                <div>
                    <label class="ybt-form-label"><?php _e('Status:', 'ybt-packer'); ?></label>
                    <select id="filter-status" class="ybt-form-select">
                        <option value=""><?php _e('All Statuses', 'ybt-packer'); ?></option>
                        <option value="draft"><?php _e('Draft', 'ybt-packer'); ?></option>
                        <option value="sent"><?php _e('Sent', 'ybt-packer'); ?></option>
                        <option value="paid"><?php _e('Paid', 'ybt-packer'); ?></option>
                        <option value="cancelled"><?php _e('Cancelled', 'ybt-packer'); ?></option>
                    </select>
                </div>
                <div>
                    <label class="ybt-form-label"><?php _e('Search:', 'ybt-packer'); ?></label>
                    <input type="text" id="filter-search" class="ybt-form-input" placeholder="<?php esc_attr_e('Invoice #, username, or batch ID...', 'ybt-packer'); ?>">
                </div>
                <div style="display:flex;align-items:flex-end;gap:var(--ybt-space-2);">
                    <button class="ybt-btn ybt-btn-primary" id="apply-filters"><i class="fas fa-search me-1"></i> <?php _e('Filter', 'ybt-packer'); ?></button>
                </div>
                <div style="display:flex;align-items:flex-end;">
                    <button class="ybt-btn ybt-btn-outline" id="clear-filters"><i class="fas fa-times me-1"></i> <?php _e('Clear', 'ybt-packer'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice List -->
    <div class="glass-card">
        <div class="info-card-header">
            <span><i class="fas fa-list-alt me-2"></i><?php _e('Invoice List', 'ybt-packer'); ?> <span id="invoice-total-display" class="text-muted fw-normal">(0)</span></span>
        </div>
        <div class="info-card-body" style="padding:0;">
            <div id="invoices-loading" class="ybt-text-center" style="padding:var(--ybt-space-16) 0;">
                <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                <p class="text-muted" style="margin-top:var(--ybt-space-2);"><?php _e('Loading invoices...', 'ybt-packer'); ?></p>
            </div>
            <div id="invoices-empty" class="ybt-text-center" style="display:none;padding:var(--ybt-space-16) 0;">
                <i class="fas fa-file-invoice fa-3x mb-3 text-muted" style="opacity:0.25;"></i>
                <h4 class="text-muted"><?php _e('No Invoices Yet', 'ybt-packer'); ?></h4>
                <p class="text-muted ybt-text-sm"><?php _e('Invoices are automatically generated when batches are marked as packed.', 'ybt-packer'); ?></p>
            </div>
            <table id="invoices-table" class="admin-table" style="width:100%;display:none;">
                <thead>
                    <tr>
                        <th><?php _e('Invoice #', 'ybt-packer'); ?></th>
                        <th><?php _e('User', 'ybt-packer'); ?></th>
                        <th><?php _e('Batch', 'ybt-packer'); ?></th>
                        <th class="ybt-text-center"><?php _e('Items', 'ybt-packer'); ?></th>
                        <th class="ybt-text-center"><?php _e('Cartons', 'ybt-packer'); ?></th>
                        <th class="ybt-text-right"><?php _e('Total', 'ybt-packer'); ?></th>
                        <th><?php _e('Status', 'ybt-packer'); ?></th>
                        <th><?php _e('Date', 'ybt-packer'); ?></th>
                        <th class="ybt-text-right"><?php _e('Actions', 'ybt-packer'); ?></th>
                    </tr>
                </thead>
                <tbody id="invoices-tbody"></tbody>
            </table>
            <div id="invoices-pagination" class="ybt-text-center" style="padding:var(--ybt-space-4);border-top:1px solid var(--ybt-border-light);display:none;"></div>
        </div>
    </div>
</div>

<!-- Invoice Detail Modal -->
<div id="invoice-detail-modal" class="ybt-modal-overlay">
    <div class="ybt-modal" style="max-width:700px;max-height:90vh;overflow-y:auto;">
        <div class="ybt-modal-header">
            <h3><?php _e('🧾 Invoice Details', 'ybt-packer'); ?></h3>
            <button type="button" class="ybt-modal-close close-modal">&times;</button>
        </div>
        <div class="ybt-modal-body" id="invoice-detail-content" style="text-align:left;padding:var(--ybt-space-6);"></div>
        <div class="ybt-modal-footer">
            <button type="button" class="ybt-btn ybt-btn-outline close-modal"><?php _e('Close', 'ybt-packer'); ?></button>
        </div>
    </div>
</div>

<style>
/* Hero Header */
.ybt-hero-header {
    background: var(--ybt-gradient-header);
    padding: 40px 30px 32px;
    margin: 0 -32px 28px;
    position: relative;
    overflow: hidden;
    display: flex;
    justify-content: space-between;
    align-items: center;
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
    background: radial-gradient(circle, rgba(212,168,67,0.15) 0%, transparent 70%);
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
    color: rgba(255,255,255,0.9);
    margin-bottom: 12px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.15));
}

.ybt-hero-header__title {
    color: #ffffff !important;
    font-size: 32px;
    font-weight: 800;
    margin: 0 0 6px 0;
    text-shadow: 0 2px 8px rgba(0,0,0,0.12);
    letter-spacing: -0.5px;
}

.ybt-hero-header__subtitle {
    color: rgba(255,255,255,0.85);
    font-size: 15px;
    margin: 0;
    font-weight: 400;
}

.ybt-hero-header__actions {
    position: relative;
    z-index: 1;
}

.ybt-hero-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: var(--ybt-radius);
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: var(--ybt-transition);
    border: none;
    font-family: var(--ybt-font);
}

.ybt-hero-btn--glass {
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    color: #ffffff;
    border: 1px solid rgba(255,255,255,0.25);
}

.ybt-hero-btn--glass:hover {
    background: rgba(255,255,255,0.3);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

/* Status Badges */
.inv-status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.inv-status-draft { background: var(--ybt-warning-light); color: var(--ybt-warning); }
.inv-status-sent { background: var(--ybt-info-light); color: var(--ybt-info); }
.inv-status-paid { background: var(--ybt-success-light); color: #047857; }
.inv-status-cancelled { background: var(--ybt-danger-light); color: var(--ybt-danger); text-decoration: line-through; }

/* Detail Grid */
.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 20px;
}

.detail-item {
    background: var(--ybt-bg-hover);
    padding: 12px;
    border-radius: var(--ybt-radius);
    border: 1px solid var(--ybt-border-light);
}

.detail-item .label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--ybt-text-muted);
    font-weight: 600;
}

.detail-item .value {
    font-size: 16px;
    font-weight: 700;
    color: var(--ybt-text-primary);
    margin-top: 4px;
}

.detail-item .value.green { color: #047857; }

/* Tracking Tags */
.detail-tracking-list { margin: 12px 0; }
.detail-tracking-list .tag {
    display: inline-block;
    background: var(--ybt-success-subtle);
    color: #047857;
    padding: 4px 10px;
    border-radius: var(--ybt-radius);
    font-size: 12px;
    margin: 2px 4px 2px 0;
    font-weight: 500;
}

/* Shipping Address Block */
.detail-address {
    background: var(--ybt-bg-hover);
    padding: 12px;
    border-radius: var(--ybt-radius);
    border: 1px solid var(--ybt-border-light);
    margin-bottom: 20px;
}

.detail-address .label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--ybt-text-muted);
    font-weight: 600;
    margin-bottom: 4px;
}

.detail-address .value {
    font-size: 14px;
    color: var(--ybt-text-primary);
}

/* Carton Table */
.detail-carton-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.detail-carton-table th {
    text-align: left;
    padding: 6px;
    background: var(--ybt-bg-hover);
    border-bottom: 1px solid var(--ybt-border-light);
    color: var(--ybt-text-muted);
    font-weight: 600;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.detail-carton-table td {
    padding: 6px;
    border-bottom: 1px solid var(--ybt-border-light);
}

.detail-carton-table td:last-child {
    text-align: right;
    font-weight: 600;
}

/* Detail Section Headers */
.detail-section-label {
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 8px;
    color: var(--ybt-text-primary);
}

/* Detail Action Buttons */
.detail-actions {
    margin-top: 20px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

/* Responsive Hero */
@media (max-width: 768px) {
    .ybt-hero-header {
        margin: 0 -24px 24px;
        padding: 28px 20px 24px;
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }

    .ybt-hero-header__title {
        font-size: 24px;
    }

    .ybt-hero-header__subtitle {
        font-size: 13px;
    }
}
</style>

<!-- JS extracted to admin-page-invoices.js and enqueued via wp_enqueue_script -->

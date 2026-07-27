<?php
/**
 * Printable Invoice Template 
 * Rendered by YBT_Invoice::ajax_generate_invoice_pdf()
 * 
 * Variables available: $invoice, $line_items, $carton_items, $tracking_items, $payment_settings
 */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?php echo esc_html($invoice->invoice_number); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo esc_url(YBT_PLUGIN_URL . 'assets/css/ybt-tokens.css'); ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', Arial, sans-serif; 
            color: var(--ybt-text); 
            background: var(--ybt-page-bg);
            padding: 20px;
        }
        .wrap.ybt-admin-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }

        /* Hero Header */
        .ybt-hero-header {
            background: var(--ybt-gradient-header);
            padding: var(--ybt-space-10) var(--ybt-space-8) var(--ybt-space-8);
            margin: 0 0 var(--ybt-space-7);
            border-radius: var(--ybt-radius);
            position: relative;
            overflow: hidden;
            box-shadow: var(--ybt-shadow-primary);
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
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .ybt-hero-header__icon {
            font-size: 36px;
            color: rgba(255, 255, 255, 0.9);
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.15));
        }
        .ybt-hero-header__title {
            color: var(--ybt-text-inverse) !important;
            font-size: 28px;
            font-weight: 800;
            margin: 0;
            text-shadow: 0 2px 8px rgba(0,0,0,0.12);
            letter-spacing: -0.5px;
        }

        /* Glass Card Base */
        .ybt-glass-card {
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius);
            box-shadow: var(--ybt-glass-shadow);
            transition: var(--ybt-transition);
        }
        .ybt-glass-card:hover {
            box-shadow: 0 12px 40px rgba(11, 122, 112, 0.18);
            border-color: rgba(11, 122, 112, 0.3);
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--ybt-glass-bg-solid);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius);
            box-shadow: var(--ybt-glass-shadow);
            overflow: hidden;
        }

        /* Header */
        .invoice-header {
            background: var(--ybt-gradient-header);
            color: var(--ybt-text-inverse);
            padding: var(--ybt-space-10) var(--ybt-space-10) var(--ybt-space-8);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            overflow: hidden;
        }
        .invoice-header::before {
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
        .invoice-header .brand h1 {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.5px;
            position: relative;
            z-index: 1;
        }
        .invoice-header .brand p {
            color: rgba(255,255,255,0.7);
            font-size: 12px;
            margin-top: 4px;
            position: relative;
            z-index: 1;
        }
        .invoice-header .invoice-meta {
            text-align: right;
            position: relative;
            z-index: 1;
        }
        .invoice-header .invoice-meta .invoice-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.5);
        }
        .invoice-header .invoice-meta .invoice-number {
            font-size: 20px;
            font-weight: 700;
            color: var(--ybt-gold-light);
            margin-top: 2px;
        }
        .invoice-header .invoice-meta .invoice-date {
            font-size: 12px;
            color: rgba(255,255,255,0.7);
            margin-top: 6px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 8px;
        }
        .status-draft { background: #fef3c7; color: #92400e; }
        .status-sent { background: #dbeafe; color: #1e40af; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        /* Body */
        .invoice-body { padding: 36px 40px; }

        /* Bill To / Ship To */
        .parties-row {
            display: flex;
            gap: 40px;
            margin-bottom: 36px;
        }
        .party-card {
            flex: 1;
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius-sm);
            padding: 18px;
            transition: var(--ybt-transition);
        }
        .party-card:hover {
            box-shadow: 0 8px 24px rgba(11, 122, 112, 0.12);
        }
        .party-card .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: var(--ybt-text-light);
            font-weight: 600;
            margin-bottom: 8px;
        }
        .party-card .name {
            font-size: 16px;
            font-weight: 700;
            color: var(--ybt-text);
        }
        .party-card .detail {
            font-size: 12px;
            color: var(--ybt-text-muted);
            margin-top: 4px;
            line-height: 1.5;
        }

        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: var(--ybt-space-3);
            margin-bottom: var(--ybt-space-8);
        }
        .summary-card {
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius-sm);
            padding: 16px;
            text-align: center;
            transition: var(--ybt-transition);
        }
        .summary-card:hover {
            box-shadow: 0 8px 24px rgba(11, 122, 112, 0.12);
        }
        .summary-card .num {
            font-size: 24px;
            font-weight: 700;
            color: var(--ybt-text);
        }
        .summary-card .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--ybt-text-light);
            font-weight: 600;
            margin-top: 4px;
        }

        /* Tables */
        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ybt-text);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: var(--ybt-space-2);
        }
        .section-title .icon {
            width: 28px;
            height: 28px;
            background: var(--ybt-primary-muted);
            border-radius: var(--ybt-radius-xs);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
        }
        table thead th {
            background: rgba(11, 122, 112, 0.06);
            padding: 10px 14px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--ybt-text-muted);
            font-weight: 600;
            text-align: left;
            border-bottom: 2px solid rgba(11, 122, 112, 0.15);
        }
        table tbody td {
            padding: 12px 14px;
            font-size: 13px;
            border-bottom: 1px solid rgba(11, 122, 112, 0.08);
            color: var(--ybt-text-primary);
        }
        table tbody tr:hover { background: var(--ybt-primary-muted); }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: 600; }

        /* Totals */
        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 32px;
        }
        .totals-table {
            width: 320px;
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius-sm);
            padding: 16px;
        }
        .totals-table .row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
            color: var(--ybt-text-muted);
        }
        .totals-table .row.total {
            border-top: 2px solid rgba(11, 122, 112, 0.15);
            margin-top: 8px;
            padding-top: 14px;
            font-size: 18px;
            font-weight: 700;
            color: var(--ybt-text);
        }
        .totals-table .row.total .amount { color: var(--ybt-primary); }

        /* Payment Info */
        .payment-info {
            background: linear-gradient(135deg, rgba(11, 122, 112, 0.08), rgba(8, 145, 178, 0.08));
            border: 1px solid rgba(11, 122, 112, 0.2);
            border-radius: var(--ybt-radius-sm);
            padding: 20px;
            margin-bottom: 28px;
        }
        .payment-info h3 {
            font-size: 13px;
            font-weight: 700;
            color: var(--ybt-primary-dark);
            margin-bottom: 12px;
        }
        .payment-info .detail {
            font-size: 12px;
            color: var(--ybt-primary);
            margin: 4px 0;
        }

        /* Notes */
        .notes-card {
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            border: var(--ybt-invoice-border);
            border-radius: var(--ybt-radius-sm);
            padding: 16px;
            margin-bottom: 20px;
        }
        .notes-card .label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ybt-text-muted);
            margin-bottom: 6px;
        }
        .notes-card .content {
            font-size: 13px;
            color: #334155;
        }

        /* Footer */
        .invoice-footer {
            background: rgba(11, 122, 112, 0.04);
            border-top: 1px solid rgba(11, 122, 112, 0.1);
            padding: 20px 40px;
            text-align: center;
            font-size: 11px;
            color: var(--ybt-text-light);
        }

        /* Print */
        @media print {
            body { background: #fff; padding: 0; }
            .ybt-hero-header { display: none; }
            .invoice-container { box-shadow: none; border-radius: 0; background: #fff; }
            .no-print { display: none !important; }
            .invoice-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .ybt-glass-card, .party-card, .summary-card, .totals-table, .notes-card {
                background: #f8fafc;
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
                border-color: #e2e8f0;
            }
        }

        /* Print Bar */
        .print-bar {
            max-width: 800px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .print-bar button, .print-bar a {
            padding: 8px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: var(--ybt-invoice-border);
            background: var(--ybt-glass-bg);
            backdrop-filter: var(--ybt-glass-blur);
            -webkit-backdrop-filter: var(--ybt-glass-blur);
            color: var(--ybt-text-muted);
            transition: var(--ybt-transition);
        }
        .print-bar button:hover, .print-bar a:hover {
            background: rgba(11, 122, 112, 0.1);
            border-color: rgba(11, 122, 112, 0.3);
        }
        .print-bar .btn-print {
            background: linear-gradient(135deg, var(--ybt-primary), var(--ybt-cyan));
            color: var(--ybt-text-inverse);
            border: none;
            box-shadow: var(--ybt-shadow-primary);
        }
        .print-bar .btn-print:hover {
            box-shadow: var(--ybt-shadow-colored);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="wrap ybt-admin-wrapper">
        <!-- Glassmorphism Hero Header -->
        <div class="ybt-hero-header">
            <div class="ybt-hero-header__content">
                <i class="fas fa-print ybt-hero-header__icon"></i>
                <h1 class="ybt-hero-header__title">Print Invoice</h1>
            </div>
        </div>

        <div class="print-bar no-print">
            <a href="<?php echo esc_url(admin_url('admin.php?page=ybt-invoices')); ?>">← Back to Invoices</a>
            <button class="btn-print" data-action="window-print">🖨️ Print Invoice</button>
        </div>

        <div class="invoice-container">
            <!-- Header -->
            <div class="invoice-header">
                <div class="brand">
                    <h1>🧾 <?php echo esc_html(get_bloginfo('name')); ?></h1>
                    <p>Professional Freight & Logistics</p>
                </div>
                <div class="invoice-meta">
                    <div class="invoice-label">Invoice</div>
                    <div class="invoice-number"><?php echo esc_html($invoice->invoice_number); ?></div>
                    <div class="invoice-date"><?php echo date('F j, Y', strtotime($invoice->date_created)); ?></div>
                    <div class="status-badge status-<?php echo esc_attr($invoice->status); ?>">
                        <?php echo esc_html(ucfirst($invoice->status)); ?>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="invoice-body">
                <!-- Parties -->
                <div class="parties-row">
                    <div class="party-card">
                        <div class="label">Bill To</div>
                        <div class="name"><?php echo esc_html($invoice->username); ?></div>
                        <?php if ($invoice->user_id): ?>
                            <?php $user = get_user_by('ID', $invoice->user_id); ?>
                            <?php if ($user): ?>
                                <div class="detail"><?php echo esc_html($user->user_email); ?></div>
                                <?php $phone = get_user_meta($invoice->user_id, 'phone', true); ?>
                                <?php if ($phone): ?>
                                    <div class="detail">📞 <?php echo esc_html($phone); ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="party-card">
                        <div class="label">Batch Information</div>
                        <div class="name"><?php echo esc_html($invoice->batch_id); ?></div>
                        <div class="detail">Generated: <?php echo date('M j, Y g:i A', strtotime($invoice->date_created)); ?></div>
                        <?php if ($invoice->date_sent): ?>
                            <div class="detail">Sent: <?php echo date('M j, Y', strtotime($invoice->date_sent)); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($invoice->shipping_address)): ?>
                <div class="parties-row" style="margin-top:-20px;">
                    <div class="party-card" style="flex:1;">
                        <div class="label">Shipping Address</div>
                        <div class="detail" style="font-size:14px;color:var(--ybt-text);margin-top:0;"><?php echo nl2br(esc_html($invoice->shipping_address)); ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Summary -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="num"><?php echo intval($invoice->total_items); ?></div>
                        <div class="label">Items</div>
                    </div>
                    <div class="summary-card">
                        <div class="num"><?php echo intval($invoice->total_cartons); ?></div>
                        <div class="label">Cartons</div>
                    </div>
                    <div class="summary-card">
                        <div class="num"><?php echo number_format($invoice->total_weight, 1); ?></div>
                        <div class="label">Weight (KG)</div>
                    </div>
                    <div class="summary-card">
                        <div class="num" style="color:var(--ybt-primary);"><?php echo esc_html($invoice->currency); ?> <?php echo number_format($invoice->grand_total, 2); ?></div>
                        <div class="label">Total</div>
                    </div>
                </div>

                <!-- Tracking Items -->
                <div class="section-title"><span class="icon">📦</span> Tracking Items</div>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tracking Number</th>
                            <th>Description</th>
                            <th class="text-center">Qty</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $n = 1; foreach ($tracking_items as $ti): ?>
                        <tr>
                            <td><?php echo $n++; ?></td>
                            <td class="fw-bold"><?php echo esc_html($ti['tracking_number']); ?></td>
                            <td><?php echo esc_html($ti['description'] ?: 'Package'); ?></td>
                            <td class="text-center"><?php echo intval($ti['item_count']); ?></td>
                            <td>
                                <?php echo ($ti['shipping_method'] === 'air') ? '✈️ Air' : '🚢 Sea'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Carton Breakdown -->
                <?php if (!empty($carton_items)): ?>
                <div class="section-title"><span class="icon">📋</span> Carton Breakdown</div>
                <table>
                    <thead>
                        <tr>
                            <th>Carton #</th>
                            <th class="text-right">Weight (KG)</th>
                            <th class="text-right">Amount</th>
                            <th>Currency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($carton_items as $ci): ?>
                        <tr>
                            <td class="fw-bold">Carton <?php echo intval($ci['carton_number']); ?></td>
                            <td class="text-right"><?php echo number_format(floatval($ci['weight_kg']), 2); ?></td>
                            <td class="text-right fw-bold"><?php echo number_format(floatval($ci['amount']), 2); ?></td>
                            <td><?php echo esc_html($ci['currency'] ?: 'CNY'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>

                <!-- Totals -->
                <div class="totals-section">
                    <div class="totals-table">
                        <div class="row">
                            <span>Subtotal</span>
                            <span><?php echo esc_html($invoice->currency); ?> <?php echo number_format($invoice->subtotal, 2); ?></span>
                        </div>
                        <?php if ($invoice->deduction > 0): ?>
                        <div class="row">
                            <span>Deduction</span>
                            <span>-<?php echo esc_html($invoice->deduction_currency); ?> <?php echo number_format($invoice->deduction, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($invoice->exchange_rate && $invoice->exchange_rate != 1): ?>
                        <div class="row">
                            <span>Exchange Rate</span>
                            <span>×<?php echo number_format($invoice->exchange_rate, 4); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="row total">
                            <span>Grand Total</span>
                            <span class="amount"><?php echo esc_html($invoice->currency); ?> <?php echo number_format($invoice->grand_total, 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Payment Information -->
                <?php if ($payment_settings): ?>
                <div class="payment-info">
                    <h3>💳 Payment Information</h3>
                    <div class="detail"><strong>Bank:</strong> <?php echo esc_html($payment_settings->bank_name); ?></div>
                    <div class="detail"><strong>Account Name:</strong> <?php echo esc_html($payment_settings->account_name); ?></div>
                    <div class="detail"><strong>Account Number:</strong> <?php echo esc_html($payment_settings->account_number); ?></div>
                </div>
                <?php endif; ?>

                <?php if ($invoice->notes): ?>
                <div class="notes-card">
                    <p class="label">Notes</p>
                    <p class="content"><?php echo nl2br(esc_html($invoice->notes)); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <div class="invoice-footer">
                <p><strong><?php echo esc_html(get_bloginfo('name')); ?></strong> — Auto-Generated Invoice</p>
                <p style="margin-top:4px;">Thank you for your business!</p>
            </div>
        </div>
    </div>
</body>
</html>

<?php
/**
 * Printable Packing Request Template 
 * Rendered by YBT_Packing_Export::handle_download()
 * 
 * Variables available: $username, $method, $items, $user, $user_email, $user_phone, $user_mark
 */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing Print - <?php echo esc_html($username); ?> (<?php echo esc_html(strtoupper($method)); ?>)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            color: var(--color-gray-800); 
            background: linear-gradient(135deg, var(--primary-teal), var(--cyan));
            min-height: 100vh;
            padding: 40px;
            margin: 0;
        }
        .wrap.ybt-admin-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .glassmorphism-hero {
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--border-glass);
            border-radius: 16px;
            padding: 30px 40px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-glass);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .hero-icon {
            font-size: 40px;
            color: var(--primary-teal);
            background: linear-gradient(135deg, var(--primary-teal), var(--cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-title {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            color: var(--color-gray-900);
        }
        .hero-subtitle {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--color-gray-500);
        }
        
        .print-bar {
            margin-bottom: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid var(--border-glass);
            background: var(--bg-glass);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: var(--color-gray-700);
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .btn:hover {
            background: var(--color-gray-100);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-teal), var(--cyan));
            color: #fff;
            border: none;
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .user-info {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 12px;
            border: 1px solid var(--border-glass);
            box-shadow: var(--shadow-glass);
        }
        .info-col {
            flex: 1;
        }
        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            color: var(--color-gray-500);
            font-weight: 600;
            margin-bottom: 6px;
        }
        .info-value {
            font-size: 15px;
            font-weight: 500;
            color: var(--color-gray-900);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 1px solid var(--border-glass);
            overflow: hidden;
            box-shadow: var(--shadow-glass);
        }
        th, td {
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid var(--border-glass);
        }
        th {
            background: linear-gradient(135deg, var(--primary-teal), var(--cyan));
            font-weight: 600;
            color: #fff;
            font-size: 13px;
            text-transform: uppercase;
        }
        td {
            font-size: 14px;
        }
        tr:nth-child(even) {
            background-color: rgba(255, 255, 255, 0.3);
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .date-cell { font-size: 12px; color: var(--color-gray-500); }
        
        .summary {
            display: flex;
            justify-content: flex-end;
        }
        .summary-box {
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--border-glass);
            padding: 20px 30px;
            border-radius: 12px;
            min-width: 280px;
            box-shadow: var(--shadow-glass);
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .summary-row.total {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 2px solid var(--border-glass);
            font-weight: 700;
            font-size: 18px;
            color: var(--primary-teal);
            margin-bottom: 0;
        }
        
        .badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            background: var(--color-gray-100);
            color: var(--color-gray-600);
        }
        .badge.air { background: rgba(14, 165, 233, 0.15); color: #0284c7; }
        .badge.sea { background: rgba(22, 163, 74, 0.15); color: var(--color-success); }
        
        .signature-area {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px dashed var(--color-gray-300);
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            width: 45%;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid var(--color-gray-400);
            height: 30px;
            margin-bottom: 10px;
        }
        .signature-label {
            font-size: 12px;
            color: var(--color-gray-500);
            text-transform: uppercase;
        }
        
        @media print {
            body { 
                background: #fff; 
                padding: 20px;
            }
            .wrap.ybt-admin-wrapper {
                padding: 0;
            }
            .glassmorphism-hero, .user-info, table, .summary-box {
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
                background: #fff;
                border: 1px solid var(--color-gray-200);
                box-shadow: none;
            }
            .hero-icon {
                background: none;
                -webkit-text-fill-color: var(--primary-teal);
                color: var(--primary-teal);
            }
            th {
                background: var(--color-gray-100) !important;
                color: var(--color-gray-600) !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display: none !important; }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .user-info { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr:nth-child(even) { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="wrap ybt-admin-wrapper">
        <div class="print-bar no-print">
            <a href="javascript:history.back()" class="btn">← Back</a>
            <button class="btn btn-primary" data-action="window-print"><i class="fas fa-print"></i> Print Request</button>
        </div>

        <div class="glassmorphism-hero">
            <div class="hero-icon">
                <i class="fas fa-print"></i>
            </div>
            <div>
                <h1 class="hero-title">Packing Print</h1>
                <p class="hero-subtitle"><?php echo esc_html(get_bloginfo('name')); ?></p>
            </div>
        </div>

        <div class="user-info">
            <div class="info-col">
                <div class="info-label">Customer Name</div>
                <div class="info-value"><?php echo esc_html($username); ?></div>
            </div>
            <div class="info-col">
                <div class="info-label">Email / Phone</div>
                <div class="info-value"><?php echo esc_html($user_email); ?> / <?php echo esc_html($user_phone); ?></div>
            </div>
            <div class="info-col">
                <div class="info-label">Mark</div>
                <div class="info-value"><?php echo esc_html($user_mark); ?></div>
            </div>
            <?php if (!empty($user_address)): ?>
            <div class="info-col" style="flex: 2;">
                <div class="info-label">Shipping Address</div>
                <div class="info-value" style="font-size: 13px;"><?php echo nl2br(esc_html($user_address)); ?></div>
            </div>
            <?php endif; ?>
        </div>

        <div class="header-meta" style="margin-bottom: 20px; text-align: right;">
            <div class="badge <?php echo esc_attr($method); ?>"><?php echo esc_html(strtoupper($method)); ?> FREIGHT</div>
            <p style="margin-top: 10px; color: var(--color-gray-500); font-size: 14px;">Date: <?php echo date('Y-m-d'); ?></p>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="25%">Tracking Number</th>
                    <th width="30%">Description</th>
                    <th width="10%" class="text-center">Items</th>
                    <th width="15%">Date Requested</th>
                    <th width="10%">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                $total_pkg = 0;
                foreach ($items as $item):
                    $count = intval($item->item_count ?: 1);
                    $total_pkg += $count;
                ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td style="font-weight: 500; font-family: monospace; font-size: 15px;"><?php echo esc_html($item->tracking_number); ?></td>
                    <td><?php echo esc_html($item->description); ?></td>
                    <td class="text-center"><?php echo $count; ?></td>
                    <td class="date-cell"><?php echo !empty($item->date_packing_requested) ? esc_html(date('Y-m-d H:i', strtotime($item->date_packing_requested))) : '—'; ?></td>
                    <td>
                        <?php if ($item->status === 'packing_in_progress'): ?>
                            <span style="color: var(--color-warning); font-weight: 500;">Packing...</span>
                        <?php else: ?>
                            <span style="color: var(--color-success); font-weight: 500;">Received</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-box">
                <div class="summary-row">
                    <span>Total Tracking Rows:</span>
                    <span><?php echo count($items); ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total Items (Count):</span>
                    <span><?php echo $total_pkg; ?></span>
                </div>
            </div>
        </div>
        
        <div class="signature-area">
            <div class="signature-box">
                <div class="signature-line"></div>
                <span class="signature-label">Packer Signature</span>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <span class="signature-label">Date Packed</span>
            </div>
        </div>
    </div>
</body>
</html>
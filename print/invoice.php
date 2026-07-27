<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing invoice ID.'; exit; }

$stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.address as client_address, c.tin_number as client_tin, c.phone as client_phone, c.email as client_email FROM invoices i JOIN clients c ON i.client_id=c.id WHERE i.id=?");
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) { echo 'Invoice not found.'; exit; }

$items = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id=?");
$items->execute([$id]);
$items = $items->fetchAll();

// Calculate paid amount
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE invoice_id=?");
$stmt->execute([$id]);
$paid = (float)$stmt->fetchColumn();
$balance = $inv['total'] - $paid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?= e($inv['ref_number']) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <style>
        @media print { .btn-print { display: none !important; } }
        .btn-print { position: fixed; top: 1rem; right: 1rem; padding: 0.5rem 1.5rem; background: #1a1a2e; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.9rem; z-index: 100; }
        .btn-print:hover { background: #e94560; }
    </style>
</head>
<body>
<button class="btn-print no-print" onclick="window.print()">Print</button>

<div class="print-page">
    <div class="watermark">ORIGINAL</div>

    <!-- Letterhead -->
    <div class="letterhead">
        <div>
            <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" style="max-height: 60px;">
            <h2><?= e(get_setting('company_name', 'Pentti Ltd')) ?></h2>
        </div>
        <div class="company-info">
            <?= nl2br(e(get_setting('company_address', ''))) ?><br>
            <?php if (get_setting('company_phone')): ?>Tel: <?= e(get_setting('company_phone')) ?><br><?php endif; ?>
            <?php if (get_setting('company_email')): ?>Email: <?= e(get_setting('company_email')) ?><br><?php endif; ?>
            <?php if (get_setting('company_tin')): ?>TIN: <?= e(get_setting('company_tin')) ?><br><?php endif; ?>
            <?php if (get_setting('company_website')): ?><?= e(get_setting('company_website')) ?><?php endif; ?>
        </div>
    </div>

    <!-- Document Title -->
    <div class="doc-title">Invoice</div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-block">
            <label>Bill To</label>
            <strong><?= e($inv['client_name']) ?></strong><br>
            <?php if ($inv['client_address']): ?><?= nl2br(e($inv['client_address'])) ?><br><?php endif; ?>
            <?php if ($inv['client_tin']): ?>TIN: <?= e($inv['client_tin']) ?><br><?php endif; ?>
            <?php if ($inv['client_phone']): ?>Tel: <?= e($inv['client_phone']) ?><br><?php endif; ?>
            <?php if ($inv['client_email']): ?>Email: <?= e($inv['client_email']) ?><?php endif; ?>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Invoice Details</label>
            <strong>Ref:</strong> <?= e($inv['ref_number']) ?><br>
            <strong>Date:</strong> <?= format_date($inv['date']) ?><br>
            <strong>Due Date:</strong> <?= format_date($inv['due_date']) ?><br>
            <?php if (get_setting('company_tin')): ?><strong>Our TIN:</strong> <?= e(get_setting('company_tin')) ?><?php endif; ?>
        </div>
    </div>

    <!-- Items Table -->
    <table>
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:35%">Description</th>
                <th style="width:8%; text-align:center;">Qty</th>
                <th style="width:8%; text-align:center;">Unit</th>
                <th style="width:15%; text-align:right;">Unit Price</th>
                <th style="width:14%; text-align:right;">Amount</th>
                <th style="width:15%; text-align:right;">VAT (<?= e($inv['tax_rate']) ?>%)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item):
                $item_vat = round($item['total'] * $inv['tax_rate'] / 100);
            ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($item['description']) ?></td>
                <td style="text-align:center;"><?= e($item['qty']) ?></td>
                <td style="text-align:center;"><?= e($item['unit']) ?></td>
                <td style="text-align:right;"><?= format_rwf($item['unit_price']) ?></td>
                <td style="text-align:right;"><?= format_rwf($item['total']) ?></td>
                <td style="text-align:right;"><?= format_rwf($item_vat) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-box">
        <table>
            <tr>
                <td>Subtotal</td>
                <td style="text-align:right;"><?= format_rwf($inv['subtotal']) ?></td>
            </tr>
            <tr>
                <td>VAT (<?= e($inv['tax_rate']) ?>%)</td>
                <td style="text-align:right;"><?= format_rwf($inv['tax_amount']) ?></td>
            </tr>
            <?php if ($inv['discount'] > 0): ?>
            <tr>
                <td>Discount</td>
                <td style="text-align:right;">-<?= format_rwf($inv['discount']) ?></td>
            </tr>
            <?php endif; ?>
            <tr class="grand-total">
                <td>Grand Total</td>
                <td style="text-align:right;"><?= format_rwf($inv['total']) ?></td>
            </tr>
            <?php if ($paid > 0): ?>
            <tr>
                <td>Amount Paid</td>
                <td style="text-align:right;"><?= format_rwf($paid) ?></td>
            </tr>
            <tr style="font-weight:700; color: <?= $balance > 0 ? '#dc3545' : '#198754' ?>;">
                <td>Balance Due</td>
                <td style="text-align:right;"><?= format_rwf($balance) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <!-- Payment Instructions -->
    <div style="margin-top: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 6px;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Payment Instructions</strong>
        <div style="margin-top: 0.5rem; font-size: 0.9rem;">
            <?php if (get_setting('bank_name')): ?><strong>Bank:</strong> <?= e(get_setting('bank_name')) ?><br><?php endif; ?>
            <?php if (get_setting('bank_account_name')): ?><strong>Account Name:</strong> <?= e(get_setting('bank_account_name')) ?><br><?php endif; ?>
            <?php if (get_setting('bank_account_number')): ?><strong>Account Number:</strong> <?= e(get_setting('bank_account_number')) ?><br><?php endif; ?>
            <?php if (get_setting('bank_swift')): ?><strong>SWIFT:</strong> <?= e(get_setting('bank_swift')) ?><br><?php endif; ?>
            <?php if (get_setting('momo_number')): ?><strong>MTN MoMo:</strong> <?= e(get_setting('momo_number')) ?><br><?php endif; ?>
            <br>Please include invoice reference <strong><?= e($inv['ref_number']) ?></strong> with your payment.
        </div>
    </div>

    <?php if ($inv['notes']): ?>
    <div style="margin-top: 1rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Notes</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($inv['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Signature / Stamp -->
    <div class="signature-block">
        <div>
            <div class="signature-line">Authorized Signature</div>
        </div>
        <div style="text-align: center;">
            <div style="border: 2px dashed #ccc; padding: 1.5rem; margin-top: 1rem; color: #aaa; font-size: 0.8rem;">
                Company Stamp
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer-note">
        <?= e(get_setting('footer_text', 'Thank you for your business.')) ?>
    </div>
</div>

<?php if (!empty($_GET['auto_print'])): ?>
<script>window.onload = function() { window.print(); };</script>
<?php endif; ?>
</body>
</html>

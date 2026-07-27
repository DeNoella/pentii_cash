<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing purchase order ID.'; exit; }

$stmt = $pdo->prepare("SELECT po.*, s.name as supplier_name, s.address as supplier_address, s.phone as supplier_phone, s.email as supplier_email, s.tin_number as supplier_tin FROM purchase_orders po JOIN suppliers s ON po.supplier_id=s.id WHERE po.id=?");
$stmt->execute([$id]);
$po = $stmt->fetch();
if (!$po) { echo 'Purchase order not found.'; exit; }

$items = $pdo->prepare("SELECT * FROM po_items WHERE po_id=?");
$items->execute([$id]);
$items = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order - <?= e($po['ref_number']) ?></title>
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
        </div>
    </div>

    <!-- Document Title -->
    <div class="doc-title">Purchase Order</div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-block">
            <label>Supplier</label>
            <strong><?= e($po['supplier_name']) ?></strong><br>
            <?php if (!empty($po['supplier_address'])): ?><?= nl2br(e($po['supplier_address'])) ?><br><?php endif; ?>
            <?php if (!empty($po['supplier_tin'])): ?>TIN: <?= e($po['supplier_tin']) ?><br><?php endif; ?>
            <?php if (!empty($po['supplier_phone'])): ?>Tel: <?= e($po['supplier_phone']) ?><br><?php endif; ?>
            <?php if (!empty($po['supplier_email'])): ?>Email: <?= e($po['supplier_email']) ?><?php endif; ?>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Order Details</label>
            <strong>PO Ref:</strong> <?= e($po['ref_number']) ?><br>
            <strong>Date:</strong> <?= format_date($po['date']) ?><br>
            <?php if (!empty($po['expected_date'])): ?><strong>Expected Delivery:</strong> <?= format_date($po['expected_date']) ?><br><?php endif; ?>
            <strong>Status:</strong> <?= ucwords(str_replace('_', ' ', $po['status'])) ?>
        </div>
    </div>

    <!-- Items Table -->
    <table>
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:40%">Description</th>
                <th style="width:10%; text-align:center;">Qty</th>
                <th style="width:10%; text-align:center;">Unit</th>
                <th style="width:17%; text-align:right;">Unit Price</th>
                <th style="width:18%; text-align:right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($item['description']) ?></td>
                <td style="text-align:center;"><?= e($item['qty']) ?></td>
                <td style="text-align:center;"><?= e($item['unit']) ?></td>
                <td style="text-align:right;"><?= format_rwf($item['unit_price']) ?></td>
                <td style="text-align:right;"><?= format_rwf($item['total']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-box">
        <table>
            <tr>
                <td>Subtotal</td>
                <td style="text-align:right;"><?= format_rwf($po['subtotal']) ?></td>
            </tr>
            <?php if (!empty($po['tax_amount']) && $po['tax_amount'] > 0): ?>
            <tr>
                <td>VAT (<?= e($po['tax_rate'] ?? 18) ?>%)</td>
                <td style="text-align:right;"><?= format_rwf($po['tax_amount']) ?></td>
            </tr>
            <?php endif; ?>
            <tr class="grand-total">
                <td>Grand Total</td>
                <td style="text-align:right;"><?= format_rwf($po['total']) ?></td>
            </tr>
        </table>
    </div>

    <?php if (!empty($po['notes'])): ?>
    <div style="margin-top: 1.5rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Notes / Special Instructions</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($po['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Authorized Signature -->
    <div class="signature-block">
        <div>
            <div class="signature-line">Authorized Signature</div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Title / Date</div>
        </div>
        <div>
            <div class="signature-line">Approved By</div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Title / Date</div>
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

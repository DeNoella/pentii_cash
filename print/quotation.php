<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing quotation ID.'; exit; }

$stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.address as client_address, c.tin_number as client_tin, c.phone as client_phone, c.email as client_email FROM quotations q JOIN clients c ON q.client_id=c.id WHERE q.id=?");
$stmt->execute([$id]);
$q = $stmt->fetch();
if (!$q) { echo 'Quotation not found.'; exit; }

$items = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id=?");
$items->execute([$id]);
$items = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation - <?= e($q['ref_number']) ?></title>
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
    <div class="watermark">QUOTATION</div>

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
    <div class="doc-title">Quotation</div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-block">
            <label>Quotation To</label>
            <strong><?= e($q['client_name']) ?></strong><br>
            <?php if ($q['client_address']): ?><?= nl2br(e($q['client_address'])) ?><br><?php endif; ?>
            <?php if ($q['client_tin']): ?>TIN: <?= e($q['client_tin']) ?><br><?php endif; ?>
            <?php if ($q['client_phone']): ?>Tel: <?= e($q['client_phone']) ?><br><?php endif; ?>
            <?php if ($q['client_email']): ?>Email: <?= e($q['client_email']) ?><?php endif; ?>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Quotation Details</label>
            <strong>Ref:</strong> <?= e($q['ref_number']) ?><br>
            <strong>Date:</strong> <?= format_date($q['date']) ?><br>
            <strong>Valid Until:</strong> <?= format_date($q['valid_until']) ?>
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
                <td style="text-align:right;"><?= format_rwf($q['subtotal']) ?></td>
            </tr>
            <tr>
                <td>VAT (<?= e($q['tax_rate']) ?>%)</td>
                <td style="text-align:right;"><?= format_rwf($q['tax_amount']) ?></td>
            </tr>
            <tr class="grand-total">
                <td>Grand Total</td>
                <td style="text-align:right;"><?= format_rwf($q['total']) ?></td>
            </tr>
        </table>
    </div>

    <!-- Terms & Conditions -->
    <?php if ($q['notes']): ?>
    <div style="margin-top: 1.5rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Terms &amp; Conditions</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($q['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <div style="margin-top: 1rem; font-size: 0.9rem; color: #555;">
        <strong>Validity:</strong> This quotation is valid until <strong><?= format_date($q['valid_until']) ?></strong>.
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

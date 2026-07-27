<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing delivery note ID.'; exit; }

$stmt = $pdo->prepare("SELECT d.*, c.name as client_name, c.address as client_address, c.phone as client_phone, i.ref_number as invoice_ref FROM delivery_notes d JOIN clients c ON d.client_id=c.id LEFT JOIN invoices i ON d.invoice_id=i.id WHERE d.id=?");
$stmt->execute([$id]);
$dn = $stmt->fetch();
if (!$dn) { echo 'Delivery note not found.'; exit; }

$items = $pdo->prepare("SELECT * FROM delivery_note_items WHERE delivery_note_id=?");
$items->execute([$id]);
$items = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Note - <?= e($dn['ref_number']) ?></title>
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
            <?php if (get_setting('company_email')): ?>Email: <?= e(get_setting('company_email')) ?><?php endif; ?>
        </div>
    </div>

    <!-- Document Title -->
    <div class="doc-title">Delivery Note</div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-block">
            <label>Deliver To</label>
            <strong><?= e($dn['client_name']) ?></strong><br>
            <?php if ($dn['client_address']): ?><?= nl2br(e($dn['client_address'])) ?><br><?php endif; ?>
            <?php if ($dn['client_phone']): ?>Tel: <?= e($dn['client_phone']) ?><?php endif; ?>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Delivery Details</label>
            <strong>Ref:</strong> <?= e($dn['ref_number']) ?><br>
            <strong>Delivery Date:</strong> <?= format_date($dn['date']) ?><br>
            <?php if ($dn['invoice_ref']): ?><strong>Invoice:</strong> <?= e($dn['invoice_ref']) ?><?php endif; ?>
        </div>
    </div>

    <!-- Items Table -->
    <table>
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:55%">Description</th>
                <th style="width:15%; text-align:center;">Qty</th>
                <th style="width:15%; text-align:center;">Unit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($item['description']) ?></td>
                <td style="text-align:center;"><?= e($item['qty']) ?></td>
                <td style="text-align:center;"><?= e($item['unit']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($dn['notes']): ?>
    <div style="margin-top: 1rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Notes</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($dn['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Signature Blocks -->
    <div class="signature-block">
        <div>
            <div class="signature-line">
                Delivered By: <?= e($dn['delivered_by']) ?>
            </div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Date / Signature</div>
        </div>
        <div>
            <div class="signature-line">
                Received By: <?= e($dn['received_by']) ?>
            </div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Date / Signature</div>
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

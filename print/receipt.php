<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing receipt ID.'; exit; }

$stmt = $pdo->prepare("SELECT r.*, c.name as client_name, c.address as client_address, c.phone as client_phone, c.email as client_email, i.ref_number as invoice_ref FROM receipts r JOIN clients c ON r.client_id=c.id LEFT JOIN invoices i ON r.invoice_id=i.id WHERE r.id=?");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { echo 'Receipt not found.'; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?= e($r['ref_number']) ?></title>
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
    <div class="watermark">PAID</div>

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
    <div class="doc-title">Receipt</div>

    <!-- Info Grid -->
    <div class="info-grid">
        <div class="info-block">
            <label>Received From</label>
            <strong><?= e($r['client_name']) ?></strong><br>
            <?php if ($r['client_address']): ?><?= nl2br(e($r['client_address'])) ?><br><?php endif; ?>
            <?php if ($r['client_phone']): ?>Tel: <?= e($r['client_phone']) ?><br><?php endif; ?>
            <?php if ($r['client_email']): ?>Email: <?= e($r['client_email']) ?><?php endif; ?>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Receipt Details</label>
            <strong>Ref:</strong> <?= e($r['ref_number']) ?><br>
            <strong>Date:</strong> <?= format_date($r['date']) ?><br>
            <?php if ($r['invoice_ref']): ?><strong>Invoice:</strong> <?= e($r['invoice_ref']) ?><br><?php endif; ?>
            <strong>Payment Method:</strong> <?= e(ucwords(str_replace('_', ' ', $r['payment_method']))) ?><br>
            <?php if ($r['reference_number']): ?><strong>Reference:</strong> <?= e($r['reference_number']) ?><?php endif; ?>
        </div>
    </div>

    <!-- Amount Display -->
    <div style="text-align: center; padding: 1.5rem; background: #f8f9fa; border-radius: 8px; margin: 1.5rem 0;">
        <div style="font-size: 0.85rem; text-transform: uppercase; color: #888; margin-bottom: 0.3rem;">Amount Received</div>
        <div style="font-size: 2rem; font-weight: 700; color: #1a1a2e;"><?= format_rwf($r['amount']) ?></div>
        <div style="font-size: 0.9rem; color: #555; font-style: italic; margin-top: 0.5rem;">
            <?= rwf_in_words($r['amount']) ?>
        </div>
    </div>

    <?php if ($r['notes']): ?>
    <div style="margin-top: 1rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Notes</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($r['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Signature -->
    <div class="signature-block">
        <div>
            <div class="signature-line">Received By (Cashier)</div>
        </div>
        <div>
            <div class="signature-line">Authorized Signature</div>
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

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing voucher ID.'; exit; }

$stmt = $pdo->prepare("SELECT pc.*, u.name as requested_by_name, a.name as approved_by_name FROM petty_cash pc JOIN users u ON pc.requested_by=u.id LEFT JOIN users a ON pc.approved_by=a.id WHERE pc.id=?");
$stmt->execute([$id]);
$v = $stmt->fetch();
if (!$v) { echo 'Petty cash voucher not found.'; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petty Cash Voucher - <?= e($v['ref_number']) ?></title>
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
    <div class="doc-title">Petty Cash Voucher</div>

    <!-- Voucher Details -->
    <div class="info-grid">
        <div class="info-block">
            <label>Voucher Reference</label>
            <strong style="font-size: 1.1rem;"><?= e($v['ref_number']) ?></strong>
        </div>
        <div class="info-block" style="text-align: right;">
            <label>Date</label>
            <strong><?= format_date($v['date']) ?></strong>
        </div>
    </div>

    <!-- Voucher Body -->
    <table>
        <thead>
            <tr>
                <th style="width:30%">Field</th>
                <th style="width:70%">Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Purpose / Description</strong></td>
                <td><?= e($v['description'] ?? $v['purpose'] ?? '') ?></td>
            </tr>
            <tr>
                <td><strong>Category</strong></td>
                <td><?= e($v['category'] ?? 'General') ?></td>
            </tr>
            <tr>
                <td><strong>Amount</strong></td>
                <td style="font-size: 1.2rem; font-weight: 700; color: #1a1a2e;"><?= format_rwf($v['amount']) ?></td>
            </tr>
            <tr>
                <td><strong>Amount in Words</strong></td>
                <td style="font-style: italic;"><?= rwf_in_words($v['amount']) ?></td>
            </tr>
            <?php if (!empty($v['payment_method'])): ?>
            <tr>
                <td><strong>Payment Method</strong></td>
                <td><?= e(ucwords(str_replace('_', ' ', $v['payment_method']))) ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($v['reference_number'])): ?>
            <tr>
                <td><strong>Reference</strong></td>
                <td><?= e($v['reference_number']) ?></td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (!empty($v['notes'])): ?>
    <div style="margin-top: 1rem;">
        <strong style="font-size: 0.85rem; text-transform: uppercase; color: #888;">Additional Notes</strong>
        <p style="margin-top: 0.3rem;"><?= nl2br(e($v['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Signature Blocks (3 columns) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; margin-top: 3rem;">
        <div>
            <div class="signature-line">Received By</div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Date / Signature</div>
        </div>
        <div>
            <div class="signature-line">Approved By</div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #888;">Name / Date / Signature</div>
        </div>
        <div>
            <div class="signature-line">Disbursed By</div>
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

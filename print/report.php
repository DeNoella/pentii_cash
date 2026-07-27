<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$title = $_GET['title'] ?? 'Report';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Report content can come from session or GET
$report_content = '';
if (!empty($_SESSION['print_report_content'])) {
    $report_content = $_SESSION['print_report_content'];
    // Don't clear yet — allow refreshing
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <style>
        @media print { .btn-print { display: none !important; } }
        .btn-print { position: fixed; top: 1rem; right: 1rem; padding: 0.5rem 1.5rem; background: #1a1a2e; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.9rem; z-index: 100; }
        .btn-print:hover { background: #e94560; }
        .report-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid #eee; }
        .report-meta .date-range { font-size: 0.9rem; color: #555; }
        .report-content table { width: 100%; border-collapse: collapse; }
        .report-content table th { background: #1a1a2e; color: #fff; padding: 0.5rem 0.8rem; font-size: 0.8rem; text-transform: uppercase; }
        .report-content table td { padding: 0.5rem 0.8rem; border-bottom: 1px solid #eee; }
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
    <div class="doc-title"><?= e($title) ?></div>

    <!-- Report Meta -->
    <div class="report-meta">
        <div class="date-range">
            <?php if ($date_from && $date_to): ?>
                <strong>Period:</strong> <?= format_date($date_from) ?> &mdash; <?= format_date($date_to) ?>
            <?php elseif ($date_from): ?>
                <strong>From:</strong> <?= format_date($date_from) ?>
            <?php elseif ($date_to): ?>
                <strong>Up to:</strong> <?= format_date($date_to) ?>
            <?php endif; ?>
        </div>
        <div style="font-size: 0.85rem; color: #888;">
            Generated: <?= format_datetime(date('Y-m-d H:i:s')) ?>
        </div>
    </div>

    <!-- Report Content Slot -->
    <div class="report-content">
        <?php if ($report_content): ?>
            <?= $report_content ?>
        <?php else: ?>
            <p style="text-align: center; color: #aaa; padding: 3rem 0;">No report content available. Set report data via session before navigating to this page.</p>
        <?php endif; ?>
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

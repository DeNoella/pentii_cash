<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo 'Missing memo ID.'; exit; }

$stmt = $pdo->prepare("SELECT m.*, u.name as created_by_name FROM memos m JOIN users u ON m.from_user_id=u.id WHERE m.id=?");
$stmt->execute([$id]);
$m = $stmt->fetch();
if (!$m) { echo 'Memo not found.'; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memo - <?= e($m['subject'] ?? $m['ref_number'] ?? 'Memo') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <style>
        @media print { .btn-print { display: none !important; } }
        .btn-print { position: fixed; top: 1rem; right: 1rem; padding: 0.5rem 1.5rem; background: #1a1a2e; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.9rem; z-index: 100; }
        .btn-print:hover { background: #e94560; }
        .memo-field { display: flex; margin-bottom: 0.5rem; font-size: 0.95rem; }
        .memo-field .label { font-weight: 700; width: 100px; flex-shrink: 0; color: #1a1a2e; text-transform: uppercase; font-size: 0.8rem; padding-top: 2px; }
        .memo-field .value { flex: 1; padding-bottom: 0.4rem; border-bottom: 1px solid #eee; }
        .memo-body { margin-top: 1.5rem; line-height: 1.7; font-size: 0.95rem; }
        .priority-badge { display: inline-block; padding: 0.15rem 0.6rem; border-radius: 3px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .priority-low { background: #e9ecef; color: #6c757d; }
        .priority-normal { background: #d1ecf1; color: #0c5460; }
        .priority-high { background: #fff3cd; color: #856404; }
        .priority-urgent { background: #f8d7da; color: #721c24; }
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
    <div class="doc-title">Memorandum</div>

    <!-- Memo Header Fields -->
    <div style="margin: 1.5rem 0; padding: 1rem 0; border-top: 2px solid #1a1a2e; border-bottom: 2px solid #1a1a2e;">
        <div class="memo-field">
            <div class="label">From:</div>
            <div class="value"><strong><?= e($m['created_by_name']) ?></strong></div>
        </div>

        <div class="memo-field">
            <div class="label">To:</div>
            <div class="value"><strong><?= e($m['to_department']) ?> Department</strong></div>
        </div>

        <div class="memo-field">
            <div class="label">Date:</div>
            <div class="value"><?= format_date($m['date'] ?? $m['created_at'] ?? date('Y-m-d')) ?></div>
        </div>

        <?php if (!empty($m['subject'])): ?>
        <div class="memo-field">
            <div class="label">Subject:</div>
            <div class="value"><strong><?= e($m['subject']) ?></strong></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($m['priority'])): ?>
        <div class="memo-field">
            <div class="label">Priority:</div>
            <div class="value">
                <span class="priority-badge priority-<?= e($m['priority']) ?>"><?= e(ucfirst($m['priority'])) ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Memo Body -->
    <div class="memo-body">
        <?= nl2br(e($m['body'] ?? $m['content'] ?? '')) ?>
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

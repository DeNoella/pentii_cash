<?php
$page_title = 'Operations Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Total quotations in period
$stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_quotations = (int)$stmt->fetchColumn();

// Total invoices in period
$stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_invoices = (int)$stmt->fetchColumn();

// Total delivery notes in period
$stmt = $pdo->prepare("SELECT COUNT(*) FROM delivery_notes WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_dns = (int)$stmt->fetchColumn();

// Quotation approval rate
$stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE date BETWEEN ? AND ? AND status IN ('approved','converted')");
$stmt->execute([$date_from, $date_to]);
$approved_quotations = (int)$stmt->fetchColumn();
$approval_rate = $total_quotations > 0 ? round($approved_quotations / $total_quotations * 100, 1) : 0;

// Total quotation value
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM quotations WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_quotation_value = (float)$stmt->fetchColumn();

// Total invoice value
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_invoice_value = (float)$stmt->fetchColumn();

// Documents list (union of all document types)
$stmt = $pdo->prepare("
    (SELECT 'Quotation' AS doc_type, q.ref_number, q.date, c.name AS client, q.total AS value, q.status,
            q.created_at
     FROM quotations q
     JOIN clients c ON q.client_id = c.id
     WHERE q.date BETWEEN ? AND ?)
    UNION ALL
    (SELECT 'Invoice' AS doc_type, i.ref_number, i.date, c.name AS client, i.total AS value, i.status,
            i.created_at
     FROM invoices i
     JOIN clients c ON i.client_id = c.id
     WHERE i.date BETWEEN ? AND ?)
    UNION ALL
    (SELECT 'Delivery Note' AS doc_type, d.ref_number, d.date, c.name AS client, 0 AS value, d.status,
            d.created_at
     FROM delivery_notes d
     JOIN clients c ON d.client_id = c.id
     WHERE d.date BETWEEN ? AND ?)
    ORDER BY date DESC, created_at DESC
");
$stmt->execute([$date_from, $date_to, $date_from, $date_to, $date_from, $date_to]);
$documents = $stmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="operations_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Operations Report', 'From: ' . $date_from, 'To: ' . $date_to]);
    fputcsv($output, []);
    fputcsv($output, ['Total Quotations', $total_quotations]);
    fputcsv($output, ['Total Invoices', $total_invoices]);
    fputcsv($output, ['Total Delivery Notes', $total_dns]);
    fputcsv($output, ['Approval Rate', $approval_rate . '%']);
    fputcsv($output, []);
    fputcsv($output, ['Type', 'Reference', 'Date', 'Client', 'Value (RWF)', 'Status']);
    foreach ($documents as $doc) {
        fputcsv($output, [$doc['doc_type'], $doc['ref_number'], $doc['date'], $doc['client'], $doc['value'], $doc['status']]);
    }
    fclose($output);
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?= e($date_from) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?= e($date_to) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
            <div class="col-md-2">
                <a href="?date_from=<?= e($date_from) ?>&date_to=<?= e($date_to) ?>&export=csv" class="btn btn-outline-success w-100"><i class="bi bi-download me-1"></i>Export CSV</a>
            </div>
            <div class="col-md-2">
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary w-100"><i class="bi bi-printer me-1"></i>Print Report</button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <div class="kpi-value"><?= $total_quotations ?></div>
                    <div class="kpi-label">Quotations (<?= format_rwf($total_quotation_value) ?>)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="kpi-value"><?= $total_invoices ?></div>
                    <div class="kpi-label">Invoices (<?= format_rwf($total_invoice_value) ?>)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-truck"></i></div>
                <div>
                    <div class="kpi-value"><?= $total_dns ?></div>
                    <div class="kpi-label">Delivery Notes</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="kpi-value"><?= $approval_rate ?>%</div>
                    <div class="kpi-label">Quotation Approval Rate</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Documents Table -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-list-task me-2"></i>All Documents (<?= count($documents) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Type</th>
                    <th>Reference</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th class="text-end">Value</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($documents)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No documents found for this period.</td></tr>
                <?php else: ?>
                <?php $n = 1; foreach ($documents as $doc): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><span class="badge bg-<?= $doc['doc_type'] === 'Quotation' ? 'info' : ($doc['doc_type'] === 'Invoice' ? 'success' : 'primary') ?>"><?= e($doc['doc_type']) ?></span></td>
                    <td><?= e($doc['ref_number']) ?></td>
                    <td><?= format_date($doc['date']) ?></td>
                    <td><?= e($doc['client']) ?></td>
                    <td class="text-end fw-bold"><?= $doc['value'] > 0 ? format_rwf($doc['value']) : '-' ?></td>
                    <td><?= status_badge($doc['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

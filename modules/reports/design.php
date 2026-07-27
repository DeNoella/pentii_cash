<?php
$page_title = 'Design Department Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Revenue from design category services (invoices paid in date range)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(ii.total), 0)
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'design'
      AND i.status = 'paid'
      AND i.date BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$design_revenue = (float)$stmt->fetchColumn();

// Count of quotations created by design users in date range
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM quotations q
    JOIN users u ON q.created_by = u.id
    WHERE u.role = 'design'
      AND q.date BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$design_quotations = (int)$stmt->fetchColumn();

// Total design invoices count
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT i.id)
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'design'
      AND i.date BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$design_invoices = (int)$stmt->fetchColumn();

// Table: Service Name, Qty Sold, Revenue
$stmt = $pdo->prepare("
    SELECT s.name AS service_name,
           SUM(ii.qty) AS qty_sold,
           SUM(ii.total) AS revenue
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'design'
      AND i.status = 'paid'
      AND i.date BETWEEN ? AND ?
    GROUP BY s.id, s.name
    ORDER BY revenue DESC
");
$stmt->execute([$date_from, $date_to]);
$services_data = $stmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="design_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Design Department Report', 'From: ' . $date_from, 'To: ' . $date_to]);
    fputcsv($output, []);
    fputcsv($output, ['Total Revenue', $design_revenue]);
    fputcsv($output, ['Quotations Created', $design_quotations]);
    fputcsv($output, ['Invoices', $design_invoices]);
    fputcsv($output, []);
    fputcsv($output, ['Service Name', 'Qty Sold', 'Revenue (RWF)']);
    foreach ($services_data as $row) {
        fputcsv($output, [$row['service_name'], $row['qty_sold'], $row['revenue']]);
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
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($design_revenue) ?></div>
                    <div class="kpi-label">Design Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <div class="kpi-value"><?= $design_quotations ?></div>
                    <div class="kpi-label">Quotations Created</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="kpi-value"><?= $design_invoices ?></div>
                    <div class="kpi-label">Design Invoices</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Data Table -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-palette me-2"></i>Design Services Breakdown</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Service Name</th>
                    <th class="text-end">Qty Sold</th>
                    <th class="text-end">Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($services_data)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No design services found for this period.</td></tr>
                <?php else: ?>
                <?php $n = 1; foreach ($services_data as $row): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><?= e($row['service_name']) ?></td>
                    <td class="text-end"><?= number_format($row['qty_sold'], 0) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-dark fw-bold">
                    <td colspan="3">Total</td>
                    <td class="text-end"><?= format_rwf($design_revenue) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
$page_title = 'Production Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Revenue from print category services
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(ii.total), 0)
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'print'
      AND i.status = 'paid'
      AND i.date BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$print_revenue = (float)$stmt->fetchColumn();

// Materials consumed (stock_movements OUT in date range)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(sm.qty * m.unit_cost), 0)
    FROM stock_movements sm
    JOIN materials m ON sm.material_id = m.id
    WHERE sm.type = 'out'
      AND sm.created_at BETWEEN ? AND ?
");
$stmt->execute([$date_from . ' 00:00:00', $date_to . ' 23:59:59']);
$materials_consumed = (float)$stmt->fetchColumn();

// Count of materials used
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(sm.qty), 0)
    FROM stock_movements sm
    WHERE sm.type = 'out'
      AND sm.created_at BETWEEN ? AND ?
");
$stmt->execute([$date_from . ' 00:00:00', $date_to . ' 23:59:59']);
$materials_qty = (int)$stmt->fetchColumn();

// Print services count
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT i.id)
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'print'
      AND i.date BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$print_jobs = (int)$stmt->fetchColumn();

// Table: Service Name, Qty Produced, Revenue
$stmt = $pdo->prepare("
    SELECT s.name AS service_name,
           SUM(ii.qty) AS qty_produced,
           SUM(ii.total) AS revenue
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE s.category = 'print'
      AND i.status = 'paid'
      AND i.date BETWEEN ? AND ?
    GROUP BY s.id, s.name
    ORDER BY revenue DESC
");
$stmt->execute([$date_from, $date_to]);
$services_data = $stmt->fetchAll();

// Materials used breakdown
$stmt = $pdo->prepare("
    SELECT m.name AS material_name,
           SUM(sm.qty) AS qty_used,
           m.unit,
           m.unit_cost,
           SUM(sm.qty * m.unit_cost) AS total_cost
    FROM stock_movements sm
    JOIN materials m ON sm.material_id = m.id
    WHERE sm.type = 'out'
      AND sm.created_at BETWEEN ? AND ?
    GROUP BY m.id, m.name, m.unit, m.unit_cost
    ORDER BY total_cost DESC
");
$stmt->execute([$date_from . ' 00:00:00', $date_to . ' 23:59:59']);
$materials_data = $stmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="production_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Production Report', 'From: ' . $date_from, 'To: ' . $date_to]);
    fputcsv($output, []);
    fputcsv($output, ['Print Revenue', $print_revenue]);
    fputcsv($output, ['Materials Consumed (Cost)', $materials_consumed]);
    fputcsv($output, ['Print Jobs', $print_jobs]);
    fputcsv($output, []);
    fputcsv($output, ['Service Name', 'Qty Produced', 'Revenue (RWF)']);
    foreach ($services_data as $row) {
        fputcsv($output, [$row['service_name'], $row['qty_produced'], $row['revenue']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Material Name', 'Qty Used', 'Unit', 'Unit Cost', 'Total Cost']);
    foreach ($materials_data as $row) {
        fputcsv($output, [$row['material_name'], $row['qty_used'], $row['unit'], $row['unit_cost'], $row['total_cost']]);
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
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($print_revenue) ?></div>
                    <div class="kpi-label">Print Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($materials_consumed) ?></div>
                    <div class="kpi-label">Materials Consumed</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-printer"></i></div>
                <div>
                    <div class="kpi-value"><?= $print_jobs ?></div>
                    <div class="kpi-label">Print Jobs</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-stack"></i></div>
                <div>
                    <div class="kpi-value"><?= number_format($materials_qty) ?></div>
                    <div class="kpi-label">Material Units Used</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Production Services Table -->
<div class="card mb-4">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-printer me-2"></i>Print Services Breakdown</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Service Name</th>
                    <th class="text-end">Qty Produced</th>
                    <th class="text-end">Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($services_data)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No print services found for this period.</td></tr>
                <?php else: ?>
                <?php $n = 1; foreach ($services_data as $row): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><?= e($row['service_name']) ?></td>
                    <td class="text-end"><?= number_format($row['qty_produced'], 0) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-dark fw-bold">
                    <td colspan="3">Total</td>
                    <td class="text-end"><?= format_rwf($print_revenue) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Materials Used Table -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-box-seam me-2"></i>Materials Consumed</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Material</th>
                    <th class="text-end">Qty Used</th>
                    <th>Unit</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Total Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($materials_data)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No materials consumed in this period.</td></tr>
                <?php else: ?>
                <?php $n = 1; foreach ($materials_data as $row): ?>
                <tr>
                    <td><?= $n++ ?></td>
                    <td><?= e($row['material_name']) ?></td>
                    <td class="text-end"><?= number_format($row['qty_used'], 0) ?></td>
                    <td><?= e($row['unit']) ?></td>
                    <td class="text-end"><?= format_rwf($row['unit_cost']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total_cost']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-dark fw-bold">
                    <td colspan="5">Total Materials Cost</td>
                    <td class="text-end"><?= format_rwf($materials_consumed) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

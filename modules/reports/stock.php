<?php
$page_title = 'Stock Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Current stock levels
$materials = $pdo->query("
    SELECT id, name, unit, category, current_stock, reorder_level, unit_cost,
           (current_stock * unit_cost) AS stock_value
    FROM materials
    ORDER BY name
")->fetchAll();

// Total stock value
$total_stock_value = 0;
$low_stock_count = 0;
foreach ($materials as $m) {
    $total_stock_value += $m['stock_value'];
    if ($m['current_stock'] <= $m['reorder_level']) {
        $low_stock_count++;
    }
}

// Total materials count
$total_materials = count($materials);

// Stock movements in date range
$stmt = $pdo->prepare("
    SELECT sm.id, sm.type, sm.qty, sm.notes, sm.created_at,
           m.name AS material_name, m.unit,
           u.name AS created_by_name
    FROM stock_movements sm
    JOIN materials m ON sm.material_id = m.id
    JOIN users u ON sm.created_by = u.id
    WHERE sm.created_at BETWEEN ? AND ?
    ORDER BY sm.created_at DESC
");
$stmt->execute([$date_from . ' 00:00:00', $date_to . ' 23:59:59']);
$movements = $stmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="stock_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Stock Report', 'Generated: ' . date('Y-m-d H:i')]);
    fputcsv($output, []);
    fputcsv($output, ['Total Stock Value', $total_stock_value]);
    fputcsv($output, ['Total Materials', $total_materials]);
    fputcsv($output, ['Low Stock Items', $low_stock_count]);
    fputcsv($output, []);
    fputcsv($output, ['Current Stock Levels']);
    fputcsv($output, ['Material', 'Category', 'Current Stock', 'Reorder Level', 'Unit', 'Unit Cost', 'Stock Value']);
    foreach ($materials as $m) {
        fputcsv($output, [$m['name'], $m['category'], $m['current_stock'], $m['reorder_level'], $m['unit'], $m['unit_cost'], $m['stock_value']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Stock Movements (' . $date_from . ' to ' . $date_to . ')']);
    fputcsv($output, ['Date', 'Material', 'Type', 'Qty', 'By', 'Notes']);
    foreach ($movements as $mv) {
        fputcsv($output, [$mv['created_at'], $mv['material_name'], strtoupper($mv['type']), $mv['qty'], $mv['created_by_name'], $mv['notes']]);
    }
    fclose($output);
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<!-- Date Range Filter (for movements) -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Movements From</label>
                <input type="date" name="date_from" class="form-control" value="<?= e($date_from) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Movements To</label>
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
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($total_stock_value) ?></div>
                    <div class="kpi-label">Total Stock Value</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="kpi-value"><?= $total_materials ?></div>
                    <div class="kpi-label">Total Materials</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-<?= $low_stock_count > 0 ? 'danger' : 'success' ?> bg-opacity-10 text-<?= $low_stock_count > 0 ? 'danger' : 'success' ?>"><i class="bi bi-exclamation-triangle"></i></div>
                <div>
                    <div class="kpi-value"><?= $low_stock_count ?></div>
                    <div class="kpi-label">Low Stock Items</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Current Stock Levels -->
<div class="card mb-4">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-archive me-2"></i>Current Stock Levels</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Material</th>
                        <th>Category</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Reorder Level</th>
                        <th>Unit</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Stock Value</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($materials)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No materials found.</td></tr>
                    <?php else: ?>
                    <?php $n = 1; foreach ($materials as $m):
                        $is_low = $m['current_stock'] <= $m['reorder_level'];
                    ?>
                    <tr class="<?= $is_low ? 'table-danger' : '' ?>">
                        <td><?= $n++ ?></td>
                        <td>
                            <?= e($m['name']) ?>
                            <?php if ($is_low): ?>
                            <i class="bi bi-exclamation-triangle-fill text-danger ms-1" title="Low stock"></i>
                            <?php endif; ?>
                        </td>
                        <td><?= e($m['category']) ?></td>
                        <td class="text-end fw-bold <?= $is_low ? 'text-danger' : '' ?>"><?= number_format($m['current_stock']) ?></td>
                        <td class="text-end"><?= number_format($m['reorder_level']) ?></td>
                        <td><?= e($m['unit']) ?></td>
                        <td class="text-end"><?= format_rwf($m['unit_cost']) ?></td>
                        <td class="text-end fw-bold"><?= format_rwf($m['stock_value']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-dark fw-bold">
                        <td colspan="7">Total Stock Value</td>
                        <td class="text-end"><?= format_rwf($total_stock_value) ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stock Movements -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-arrow-left-right me-2"></i>Stock Movements (<?= format_date($date_from) ?> - <?= format_date($date_to) ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Material</th>
                        <th>Type</th>
                        <th class="text-end">Qty</th>
                        <th>By</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No movements in this period.</td></tr>
                    <?php else: ?>
                    <?php $n = 1; foreach ($movements as $mv): ?>
                    <tr>
                        <td><?= $n++ ?></td>
                        <td class="small"><?= format_datetime($mv['created_at']) ?></td>
                        <td><?= e($mv['material_name']) ?></td>
                        <td>
                            <span class="badge bg-<?= $mv['type'] === 'in' ? 'success' : ($mv['type'] === 'out' ? 'danger' : 'warning') ?>">
                                <?= strtoupper($mv['type']) ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold"><?= number_format($mv['qty']) ?> <?= e($mv['unit']) ?></td>
                        <td class="small"><?= e($mv['created_by_name']) ?></td>
                        <td class="small text-muted"><?= e($mv['notes']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

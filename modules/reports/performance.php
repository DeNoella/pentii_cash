<?php
$page_title = 'Performance Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Revenue by service category
$stmt = $pdo->prepare("
    SELECT s.category,
           COALESCE(SUM(ii.total), 0) AS revenue
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE i.status = 'paid'
      AND i.date BETWEEN ? AND ?
    GROUP BY s.category
    ORDER BY revenue DESC
");
$stmt->execute([$date_from, $date_to]);
$category_revenue = $stmt->fetchAll();

$cat_labels = [];
$cat_values = [];
$cat_colors = ['#198754', '#0d6efd', '#ffc107', '#fd7e14', '#6f42c1', '#e94560'];
foreach ($category_revenue as $cr) {
    $cat_labels[] = ucfirst($cr['category']);
    $cat_values[] = (float)$cr['revenue'];
}
$total_revenue = array_sum($cat_values);

// Revenue by client (top 10)
$stmt = $pdo->prepare("
    SELECT c.name AS client_name,
           COALESCE(SUM(r.amount), 0) AS revenue
    FROM receipts r
    JOIN clients c ON r.client_id = c.id
    WHERE r.date BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY revenue DESC
    LIMIT 10
");
$stmt->execute([$date_from, $date_to]);
$top_clients = $stmt->fetchAll();

// Quotation-to-Invoice conversion rate
$stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_quotes = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE date BETWEEN ? AND ? AND status = 'converted'");
$stmt->execute([$date_from, $date_to]);
$converted_quotes = (int)$stmt->fetchColumn();
$conversion_rate = $total_quotes > 0 ? round($converted_quotes / $total_quotes * 100, 1) : 0;

// Average invoice value
$stmt = $pdo->prepare("SELECT AVG(total) FROM invoices WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$avg_invoice = (float)$stmt->fetchColumn();

// Total invoices
$stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$total_invoices = (int)$stmt->fetchColumn();

// Employee productivity (documents created by user)
$stmt = $pdo->prepare("
    SELECT u.name AS user_name, u.role,
           (SELECT COUNT(*) FROM quotations q WHERE q.created_by = u.id AND q.date BETWEEN ? AND ?) AS quotations,
           (SELECT COUNT(*) FROM invoices i WHERE i.created_by = u.id AND i.date BETWEEN ? AND ?) AS invoices,
           (SELECT COUNT(*) FROM delivery_notes d WHERE d.created_by = u.id AND d.date BETWEEN ? AND ?) AS delivery_notes,
           (SELECT COUNT(*) FROM receipts r WHERE r.created_by = u.id AND r.date BETWEEN ? AND ?) AS receipts
    FROM users u
    WHERE u.status = 1
    ORDER BY u.name
");
$stmt->execute([
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to,
]);
$productivity = $stmt->fetchAll();

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="performance_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Performance Report', 'From: ' . $date_from, 'To: ' . $date_to]);
    fputcsv($output, []);
    fputcsv($output, ['Total Revenue', $total_revenue]);
    fputcsv($output, ['Average Invoice Value', round($avg_invoice)]);
    fputcsv($output, ['Conversion Rate', $conversion_rate . '%']);
    fputcsv($output, []);
    fputcsv($output, ['Revenue by Category']);
    fputcsv($output, ['Category', 'Revenue']);
    foreach ($category_revenue as $cr) {
        fputcsv($output, [ucfirst($cr['category']), $cr['revenue']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Top 10 Clients by Revenue']);
    fputcsv($output, ['Client', 'Revenue']);
    foreach ($top_clients as $tc) {
        fputcsv($output, [$tc['client_name'], $tc['revenue']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Employee Productivity']);
    fputcsv($output, ['User', 'Role', 'Quotations', 'Invoices', 'Delivery Notes', 'Receipts', 'Total']);
    foreach ($productivity as $p) {
        $total = $p['quotations'] + $p['invoices'] + $p['delivery_notes'] + $p['receipts'];
        fputcsv($output, [$p['user_name'], $p['role'], $p['quotations'], $p['invoices'], $p['delivery_notes'], $p['receipts'], $total]);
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
                    <div class="kpi-value"><?= format_rwf($total_revenue) ?></div>
                    <div class="kpi-label">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($avg_invoice) ?></div>
                    <div class="kpi-label">Avg Invoice Value</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <div class="kpi-value"><?= $conversion_rate ?>%</div>
                    <div class="kpi-label">Quote-to-Invoice Rate</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <div class="kpi-value"><?= $total_invoices ?></div>
                    <div class="kpi-label">Total Invoices</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Revenue by Category Chart -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Revenue by Service Category</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if (empty($category_revenue)): ?>
                <p class="text-muted">No revenue data for this period.</p>
                <?php else: ?>
                <canvas id="categoryChart" style="max-height: 300px;"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top Clients -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-people me-2"></i>Top 10 Clients by Revenue</h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Client</th>
                            <th class="text-end">Revenue</th>
                            <th>Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($top_clients)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No client revenue data.</td></tr>
                        <?php else: ?>
                        <?php
                        $total_client_rev = array_sum(array_column($top_clients, 'revenue'));
                        $n = 1;
                        foreach ($top_clients as $tc):
                            $share = $total_client_rev > 0 ? round($tc['revenue'] / $total_client_rev * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><?= $n++ ?></td>
                            <td><?= e($tc['client_name']) ?></td>
                            <td class="text-end fw-bold"><?= format_rwf($tc['revenue']) ?></td>
                            <td>
                                <div class="progress" style="height: 6px; width: 80px;">
                                    <div class="progress-bar bg-success" style="width: <?= $share ?>%"></div>
                                </div>
                                <small class="text-muted"><?= $share ?>%</small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Employee Productivity -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-person-badge me-2"></i>Employee Productivity</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Role</th>
                        <th class="text-end">Quotations</th>
                        <th class="text-end">Invoices</th>
                        <th class="text-end">Delivery Notes</th>
                        <th class="text-end">Receipts</th>
                        <th class="text-end">Total Docs</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $n = 1; foreach ($productivity as $p):
                        $total_docs = $p['quotations'] + $p['invoices'] + $p['delivery_notes'] + $p['receipts'];
                        if ($total_docs === 0) continue;
                    ?>
                    <tr>
                        <td><?= $n++ ?></td>
                        <td><?= e($p['user_name']) ?></td>
                        <td><span class="badge bg-secondary"><?= e(ucfirst($p['role'])) ?></span></td>
                        <td class="text-end"><?= $p['quotations'] ?></td>
                        <td class="text-end"><?= $p['invoices'] ?></td>
                        <td class="text-end"><?= $p['delivery_notes'] ?></td>
                        <td class="text-end"><?= $p['receipts'] ?></td>
                        <td class="text-end fw-bold"><?= $total_docs ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (!empty($category_revenue)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const catCtx = document.getElementById('categoryChart');
if (catCtx) {
    new Chart(catCtx.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($cat_labels) ?>,
            datasets: [{
                data: <?= json_encode($cat_values) ?>,
                backgroundColor: <?= json_encode(array_slice($cat_colors, 0, count($cat_labels))) ?>,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            cutout: '55%',
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                            return ctx.label + ': RWF ' + ctx.parsed.toLocaleString() + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

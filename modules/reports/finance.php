<?php
$page_title = 'Finance Report';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Cash In (receipts in period)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM receipts WHERE date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$cash_in = (float)$stmt->fetchColumn();

// Cash Out (petty cash disbursed + supplier invoices paid in period)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM petty_cash WHERE status = 'disbursed' AND date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$petty_out = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM supplier_invoices WHERE status = 'paid' AND date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$supplier_out = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM monthly_expenses WHERE period_year = YEAR(?) AND period_month BETWEEN MONTH(?) AND MONTH(?) AND paid = 1");
$stmt->execute([$date_from, $date_from, $date_to]);
$expenses_out = (float)$stmt->fetchColumn();

$cash_out = $petty_out + $supplier_out + $expenses_out;

// Aging receivables
$aging = ['0_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0];
$stmt = $pdo->query("
    SELECT i.id, i.total, i.due_date, COALESCE(SUM(r.amount), 0) AS paid
    FROM invoices i
    LEFT JOIN receipts r ON r.invoice_id = i.id
    WHERE i.status IN ('sent','partially_paid','overdue')
    GROUP BY i.id, i.total, i.due_date
");
$aging_invoices = $stmt->fetchAll();
$total_outstanding = 0;
foreach ($aging_invoices as $inv) {
    $balance = $inv['total'] - $inv['paid'];
    if ($balance <= 0) continue;
    $total_outstanding += $balance;
    $days = (int)((time() - strtotime($inv['due_date'])) / 86400);
    if ($days <= 30) $aging['0_30'] += $balance;
    elseif ($days <= 60) $aging['31_60'] += $balance;
    elseif ($days <= 90) $aging['61_90'] += $balance;
    else $aging['90_plus'] += $balance;
}

// Outstanding invoices list
$stmt = $pdo->query("
    SELECT i.ref_number, i.date, i.due_date, i.total, i.status,
           c.name AS client_name,
           COALESCE((SELECT SUM(r.amount) FROM receipts r WHERE r.invoice_id = i.id), 0) AS paid
    FROM invoices i
    JOIN clients c ON i.client_id = c.id
    WHERE i.status IN ('sent','partially_paid','overdue')
    ORDER BY i.due_date ASC
");
$outstanding_list = $stmt->fetchAll();

// Payment method breakdown
$stmt = $pdo->prepare("
    SELECT payment_method, SUM(amount) AS total
    FROM receipts
    WHERE date BETWEEN ? AND ?
    GROUP BY payment_method
    ORDER BY total DESC
");
$stmt->execute([$date_from, $date_to]);
$payment_methods = $stmt->fetchAll();

$pm_labels = [];
$pm_values = [];
$pm_colors = ['#198754', '#0d6efd', '#ffc107', '#fd7e14', '#6f42c1'];
foreach ($payment_methods as $i => $pm) {
    $pm_labels[] = ucwords(str_replace('_', ' ', $pm['payment_method']));
    $pm_values[] = (float)$pm['total'];
}

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="finance_report_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Finance Report', 'From: ' . $date_from, 'To: ' . $date_to]);
    fputcsv($output, []);
    fputcsv($output, ['Cash In', $cash_in]);
    fputcsv($output, ['Cash Out', $cash_out]);
    fputcsv($output, ['Net Cash Flow', $cash_in - $cash_out]);
    fputcsv($output, []);
    fputcsv($output, ['Aging Receivables']);
    fputcsv($output, ['0-30 Days', $aging['0_30']]);
    fputcsv($output, ['31-60 Days', $aging['31_60']]);
    fputcsv($output, ['61-90 Days', $aging['61_90']]);
    fputcsv($output, ['90+ Days', $aging['90_plus']]);
    fputcsv($output, ['Total Outstanding', $total_outstanding]);
    fputcsv($output, []);
    fputcsv($output, ['Outstanding Invoices']);
    fputcsv($output, ['Reference', 'Client', 'Date', 'Due Date', 'Total', 'Paid', 'Balance', 'Status']);
    foreach ($outstanding_list as $inv) {
        $balance = $inv['total'] - $inv['paid'];
        fputcsv($output, [$inv['ref_number'], $inv['client_name'], $inv['date'], $inv['due_date'], $inv['total'], $inv['paid'], $balance, $inv['status']]);
    }
    fputcsv($output, []);
    fputcsv($output, ['Payment Method Breakdown']);
    fputcsv($output, ['Method', 'Amount']);
    foreach ($payment_methods as $pm) {
        fputcsv($output, [ucwords(str_replace('_', ' ', $pm['payment_method'])), $pm['total']]);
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
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-arrow-down-circle"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($cash_in) ?></div>
                    <div class="kpi-label">Cash In</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-arrow-up-circle"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($cash_out) ?></div>
                    <div class="kpi-label">Cash Out</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-<?= ($cash_in - $cash_out) >= 0 ? 'primary' : 'danger' ?> bg-opacity-10 text-<?= ($cash_in - $cash_out) >= 0 ? 'primary' : 'danger' ?>"><i class="bi bi-arrow-left-right"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($cash_in - $cash_out) ?></div>
                    <div class="kpi-label">Net Cash Flow</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Aging Receivables -->
<div class="card mb-4">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Aging Receivables</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Period</th>
                    <th class="text-end">Amount</th>
                    <th>Proportion</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $aging_items = [
                    ['0 - 30 Days', $aging['0_30'], 'success'],
                    ['31 - 60 Days', $aging['31_60'], 'warning'],
                    ['61 - 90 Days', $aging['61_90'], 'orange'],
                    ['90+ Days', $aging['90_plus'], 'danger'],
                ];
                foreach ($aging_items as $item):
                    $pct = $total_outstanding > 0 ? round($item[1] / $total_outstanding * 100) : 0;
                ?>
                <tr>
                    <td class="fw-bold"><?= $item[0] ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($item[1]) ?></td>
                    <td style="width:40%">
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-<?= $item[2] ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                        <small class="text-muted"><?= $pct ?>%</small>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-dark fw-bold">
                    <td>Total Outstanding</td>
                    <td class="text-end"><?= format_rwf($total_outstanding) ?></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Payment Method Breakdown Chart -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Payment Method Breakdown</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if (empty($payment_methods)): ?>
                <p class="text-muted">No payments in this period.</p>
                <?php else: ?>
                <canvas id="paymentChart" style="max-height: 300px;"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Outstanding Invoices -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Outstanding Invoices (<?= count($outstanding_list) ?>)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Reference</th>
                                <th>Client</th>
                                <th>Due Date</th>
                                <th class="text-end">Balance</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($outstanding_list)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No outstanding invoices.</td></tr>
                            <?php else: ?>
                            <?php foreach ($outstanding_list as $inv):
                                $balance = $inv['total'] - $inv['paid'];
                            ?>
                            <tr>
                                <td class="small"><?= e($inv['ref_number']) ?></td>
                                <td class="small"><?= e($inv['client_name']) ?></td>
                                <td class="small"><?= format_date($inv['due_date']) ?></td>
                                <td class="text-end fw-bold small"><?= format_rwf($balance) ?></td>
                                <td><?= status_badge($inv['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($payment_methods)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const pmCtx = document.getElementById('paymentChart');
if (pmCtx) {
    new Chart(pmCtx.getContext('2d'), {
        type: 'pie',
        data: {
            labels: <?= json_encode($pm_labels) ?>,
            datasets: [{
                data: <?= json_encode($pm_values) ?>,
                backgroundColor: <?= json_encode(array_slice($pm_colors, 0, count($pm_labels))) ?>,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.label + ': RWF ' + ctx.parsed.toLocaleString();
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

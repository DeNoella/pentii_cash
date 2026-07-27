<?php
$page_title = 'Profit & Loss Statement';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// ---- REVENUE: Group by service category from paid invoices ----
$stmt = $pdo->prepare("
    SELECT s.category,
           COALESCE(SUM(ii.total), 0) AS revenue
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    JOIN services s ON ii.description = s.name
    WHERE i.status = 'paid'
      AND i.date BETWEEN ? AND ?
    GROUP BY s.category
    ORDER BY FIELD(s.category, 'design', 'print', 'media', 'logistics')
");
$stmt->execute([$date_from, $date_to]);
$revenue_by_cat = $stmt->fetchAll();

// Also capture any invoice items not matching a service (uncategorized revenue)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(ii.total), 0)
    FROM invoice_items ii
    JOIN invoices i ON ii.invoice_id = i.id
    LEFT JOIN services s ON ii.description = s.name
    WHERE i.status = 'paid'
      AND i.date BETWEEN ? AND ?
      AND s.id IS NULL
");
$stmt->execute([$date_from, $date_to]);
$uncategorized_revenue = (float)$stmt->fetchColumn();

$total_revenue = array_sum(array_column($revenue_by_cat, 'revenue')) + $uncategorized_revenue;

// ---- COST OF GOODS SOLD: Materials consumed (stock_movements OUT x unit_cost) ----
$stmt = $pdo->prepare("
    SELECT m.category,
           COALESCE(SUM(sm.qty * m.unit_cost), 0) AS cost
    FROM stock_movements sm
    JOIN materials m ON sm.material_id = m.id
    WHERE sm.type = 'out'
      AND sm.created_at BETWEEN ? AND ?
    GROUP BY m.category
    ORDER BY cost DESC
");
$stmt->execute([$date_from . ' 00:00:00', $date_to . ' 23:59:59']);
$cogs_breakdown = $stmt->fetchAll();
$total_cogs = array_sum(array_column($cogs_breakdown, 'cost'));

// Gross Profit
$gross_profit = $total_revenue - $total_cogs;
$gross_margin = $total_revenue > 0 ? round($gross_profit / $total_revenue * 100, 1) : 0;

// ---- OPERATING EXPENSES: Monthly fixed expenses ----
$from_month = (int)date('m', strtotime($date_from));
$from_year = (int)date('Y', strtotime($date_from));
$to_month = (int)date('m', strtotime($date_to));
$to_year = (int)date('Y', strtotime($date_to));

$stmt = $pdo->prepare("
    SELECT expense_type, COALESCE(SUM(amount), 0) AS total
    FROM monthly_expenses
    WHERE (period_year > ? OR (period_year = ? AND period_month >= ?))
      AND (period_year < ? OR (period_year = ? AND period_month <= ?))
    GROUP BY expense_type
    ORDER BY total DESC
");
$stmt->execute([$from_year, $from_year, $from_month, $to_year, $to_year, $to_month]);
$opex_breakdown = $stmt->fetchAll();
$total_opex = array_sum(array_column($opex_breakdown, 'total'));

// Also include petty cash disbursements as operating expenses
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM petty_cash WHERE status = 'disbursed' AND date BETWEEN ? AND ?");
$stmt->execute([$date_from, $date_to]);
$petty_cash_total = (float)$stmt->fetchColumn();
$total_opex += $petty_cash_total;

// Net Profit
$net_profit = $gross_profit - $total_opex;
$net_margin = $total_revenue > 0 ? round($net_profit / $total_revenue * 100, 1) : 0;

// ---- MONTH-BY-MONTH COMPARISON ----
$monthly_data = [];
$chart_labels = [];
$chart_revenue = [];
$chart_profit = [];

// Build list of months in the range
$current = new DateTime($date_from);
$current->modify('first day of this month');
$end = new DateTime($date_to);
$end->modify('first day of this month');

while ($current <= $end) {
    $m = (int)$current->format('m');
    $y = (int)$current->format('Y');
    $mStart = $current->format('Y-m-01');
    $mEnd = $current->format('Y-m-t');
    $label = $current->format('M Y');

    // Monthly revenue
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ii.total), 0)
        FROM invoice_items ii
        JOIN invoices i ON ii.invoice_id = i.id
        WHERE i.status = 'paid' AND i.date BETWEEN ? AND ?
    ");
    $stmt->execute([$mStart, $mEnd]);
    $mRevenue = (float)$stmt->fetchColumn();

    // Monthly COGS
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(sm.qty * mt.unit_cost), 0)
        FROM stock_movements sm
        JOIN materials mt ON sm.material_id = mt.id
        WHERE sm.type = 'out' AND sm.created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$mStart . ' 00:00:00', $mEnd . ' 23:59:59']);
    $mCogs = (float)$stmt->fetchColumn();

    // Monthly OpEx
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM monthly_expenses WHERE period_month = ? AND period_year = ?");
    $stmt->execute([$m, $y]);
    $mOpex = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM petty_cash WHERE status = 'disbursed' AND MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->execute([$m, $y]);
    $mPetty = (float)$stmt->fetchColumn();
    $mOpex += $mPetty;

    $mGross = $mRevenue - $mCogs;
    $mNet = $mGross - $mOpex;

    $monthly_data[] = [
        'label' => $label,
        'revenue' => $mRevenue,
        'cogs' => $mCogs,
        'gross' => $mGross,
        'opex' => $mOpex,
        'net' => $mNet,
    ];

    $chart_labels[] = $label;
    $chart_revenue[] = $mRevenue;
    $chart_profit[] = $mNet;

    $current->modify('+1 month');
}

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="profit_loss_' . $date_from . '_' . $date_to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['PROFIT & LOSS STATEMENT']);
    fputcsv($output, ['Pentti Design & Print Ltd']);
    fputcsv($output, ['Period: ' . $date_from . ' to ' . $date_to]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i')]);
    fputcsv($output, []);

    fputcsv($output, ['REVENUE']);
    foreach ($revenue_by_cat as $rc) {
        fputcsv($output, ['  ' . ucfirst($rc['category']) . ' Services', $rc['revenue']]);
    }
    if ($uncategorized_revenue > 0) {
        fputcsv($output, ['  Other Revenue', $uncategorized_revenue]);
    }
    fputcsv($output, ['TOTAL REVENUE', $total_revenue]);
    fputcsv($output, []);

    fputcsv($output, ['COST OF GOODS SOLD']);
    foreach ($cogs_breakdown as $cg) {
        fputcsv($output, ['  ' . ($cg['category'] ?: 'Uncategorized'), $cg['cost']]);
    }
    fputcsv($output, ['TOTAL COGS', $total_cogs]);
    fputcsv($output, []);

    fputcsv($output, ['GROSS PROFIT', $gross_profit]);
    fputcsv($output, ['Gross Margin', $gross_margin . '%']);
    fputcsv($output, []);

    fputcsv($output, ['OPERATING EXPENSES']);
    foreach ($opex_breakdown as $ox) {
        fputcsv($output, ['  ' . ucwords(str_replace('_', ' ', $ox['expense_type'])), $ox['total']]);
    }
    if ($petty_cash_total > 0) {
        fputcsv($output, ['  Petty Cash', $petty_cash_total]);
    }
    fputcsv($output, ['TOTAL OPERATING EXPENSES', $total_opex]);
    fputcsv($output, []);

    fputcsv($output, ['NET PROFIT', $net_profit]);
    fputcsv($output, ['Net Profit Margin', $net_margin . '%']);
    fputcsv($output, []);

    fputcsv($output, ['MONTH-BY-MONTH COMPARISON']);
    fputcsv($output, ['Month', 'Revenue', 'COGS', 'Gross Profit', 'Operating Expenses', 'Net Profit']);
    foreach ($monthly_data as $md) {
        fputcsv($output, [$md['label'], $md['revenue'], $md['cogs'], $md['gross'], $md['opex'], $md['net']]);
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

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-graph-up-arrow"></i></div>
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
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-arrow-left-right"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($gross_profit) ?></div>
                    <div class="kpi-label">Gross Profit (<?= $gross_margin ?>%)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($total_opex) ?></div>
                    <div class="kpi-label">Operating Expenses</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card border-<?= $net_profit >= 0 ? 'success' : 'danger' ?>">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-<?= $net_profit >= 0 ? 'success' : 'danger' ?> bg-opacity-10 text-<?= $net_profit >= 0 ? 'success' : 'danger' ?>"><i class="bi bi-<?= $net_profit >= 0 ? 'trophy' : 'exclamation-triangle' ?>"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($net_profit) ?></div>
                    <div class="kpi-label">Net Profit (<?= $net_margin ?>%)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- P&L Statement -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Profit & Loss Statement</h6>
                <small class="text-muted"><?= format_date($date_from) ?> &mdash; <?= format_date($date_to) ?></small>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <!-- REVENUE -->
                    <thead class="table-success">
                        <tr><th colspan="2" class="py-2">REVENUE</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenue_by_cat as $rc): ?>
                        <tr>
                            <td class="ps-4"><?= e(ucfirst($rc['category'])) ?> Services</td>
                            <td class="text-end"><?= format_rwf($rc['revenue']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($uncategorized_revenue > 0): ?>
                        <tr>
                            <td class="ps-4">Other Revenue</td>
                            <td class="text-end"><?= format_rwf($uncategorized_revenue) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="fw-bold border-top">
                            <td>Total Revenue</td>
                            <td class="text-end"><?= format_rwf($total_revenue) ?></td>
                        </tr>
                    </tbody>

                    <!-- COGS -->
                    <thead class="table-warning">
                        <tr><th colspan="2" class="py-2">COST OF GOODS SOLD</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cogs_breakdown)): ?>
                        <tr><td class="ps-4 text-muted" colspan="2">No materials consumed in this period</td></tr>
                        <?php else: ?>
                        <?php foreach ($cogs_breakdown as $cg): ?>
                        <tr>
                            <td class="ps-4"><?= e($cg['category'] ?: 'Uncategorized Materials') ?></td>
                            <td class="text-end"><?= format_rwf($cg['cost']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <tr class="fw-bold border-top">
                            <td>Total COGS</td>
                            <td class="text-end"><?= format_rwf($total_cogs) ?></td>
                        </tr>
                    </tbody>

                    <!-- GROSS PROFIT -->
                    <tbody>
                        <tr class="table-info fw-bold fs-6">
                            <td>GROSS PROFIT</td>
                            <td class="text-end"><?= format_rwf($gross_profit) ?> <small class="fw-normal">(<?= $gross_margin ?>%)</small></td>
                        </tr>
                    </tbody>

                    <!-- OPERATING EXPENSES -->
                    <thead class="table-danger">
                        <tr><th colspan="2" class="py-2">OPERATING EXPENSES</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($opex_breakdown as $ox): ?>
                        <tr>
                            <td class="ps-4"><?= e(ucwords(str_replace('_', ' ', $ox['expense_type']))) ?></td>
                            <td class="text-end"><?= format_rwf($ox['total']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($petty_cash_total > 0): ?>
                        <tr>
                            <td class="ps-4">Petty Cash Disbursements</td>
                            <td class="text-end"><?= format_rwf($petty_cash_total) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="fw-bold border-top">
                            <td>Total Operating Expenses</td>
                            <td class="text-end"><?= format_rwf($total_opex) ?></td>
                        </tr>
                    </tbody>

                    <!-- NET PROFIT -->
                    <tbody>
                        <tr class="table-<?= $net_profit >= 0 ? 'success' : 'danger' ?> fw-bold fs-5">
                            <td>NET PROFIT</td>
                            <td class="text-end"><?= format_rwf($net_profit) ?> <small class="fw-normal">(<?= $net_margin ?>%)</small></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Trend Chart -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>Revenue & Profit Trend</h6>
            </div>
            <div class="card-body">
                <?php if (count($monthly_data) < 1): ?>
                <p class="text-muted text-center">No trend data available.</p>
                <?php else: ?>
                <canvas id="plChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Month-by-Month Comparison -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-calendar3 me-2"></i>Month-by-Month Comparison</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th class="text-end">Revenue</th>
                        <th class="text-end">COGS</th>
                        <th class="text-end">Gross Profit</th>
                        <th class="text-end">OpEx</th>
                        <th class="text-end">Net Profit</th>
                        <th class="text-end">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly_data as $md):
                        $mMargin = $md['revenue'] > 0 ? round($md['net'] / $md['revenue'] * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="fw-bold"><?= e($md['label']) ?></td>
                        <td class="text-end"><?= format_rwf($md['revenue']) ?></td>
                        <td class="text-end"><?= format_rwf($md['cogs']) ?></td>
                        <td class="text-end"><?= format_rwf($md['gross']) ?></td>
                        <td class="text-end"><?= format_rwf($md['opex']) ?></td>
                        <td class="text-end fw-bold text-<?= $md['net'] >= 0 ? 'success' : 'danger' ?>"><?= format_rwf($md['net']) ?></td>
                        <td class="text-end">
                            <span class="badge bg-<?= $mMargin >= 0 ? 'success' : 'danger' ?>"><?= $mMargin ?>%</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-dark fw-bold">
                        <td>Total</td>
                        <td class="text-end"><?= format_rwf($total_revenue) ?></td>
                        <td class="text-end"><?= format_rwf($total_cogs) ?></td>
                        <td class="text-end"><?= format_rwf($gross_profit) ?></td>
                        <td class="text-end"><?= format_rwf($total_opex) ?></td>
                        <td class="text-end text-<?= $net_profit >= 0 ? 'success' : 'danger' ?>"><?= format_rwf($net_profit) ?></td>
                        <td class="text-end"><span class="badge bg-<?= $net_margin >= 0 ? 'success' : 'danger' ?>"><?= $net_margin ?>%</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (count($monthly_data) >= 1): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const plCtx = document.getElementById('plChart');
if (plCtx) {
    new Chart(plCtx.getContext('2d'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Revenue',
                    data: <?= json_encode($chart_revenue) ?>,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25,135,84,0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#198754'
                },
                {
                    label: 'Net Profit',
                    data: <?= json_encode($chart_profit) ?>,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13,110,253,0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#0d6efd'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.dataset.label + ': RWF ' + ctx.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) { return 'RWF ' + v.toLocaleString(); }
                    }
                }
            }
        }
    });
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

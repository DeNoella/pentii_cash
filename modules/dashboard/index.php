<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Revenue this month
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE date BETWEEN ? AND ?");
$stmt->execute([$month_start, $month_end]);
$revenue_month = (float)$stmt->fetchColumn();

// Outstanding invoices
$stmt = $pdo->query("SELECT COUNT(*) as cnt, COALESCE(SUM(total),0) as total FROM invoices WHERE status IN ('sent','partially_paid','overdue')");
$outstanding = $stmt->fetch();

// Pending POs
$pending_pos = (int)$pdo->query("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft','sent','partial')")->fetchColumn();

// Low stock
$low_stock = (int)$pdo->query("SELECT COUNT(*) FROM materials WHERE current_stock <= reorder_level")->fetchColumn();

// Expiring contracts
$expiring = (int)$pdo->query("SELECT COUNT(*) FROM contracts WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status IN ('active','expiring_soon')")->fetchColumn();

// Pending petty cash
$pending_pc = (int)$pdo->query("SELECT COUNT(*) FROM petty_cash WHERE status = 'pending'")->fetchColumn();

// Monthly expenses vs budget
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM monthly_expenses WHERE period_month = ? AND period_year = ?");
$stmt->execute([(int)date('m'), (int)date('Y')]);
$month_expenses = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(budgeted_amount),0) FROM budgets WHERE period_month = ? AND period_year = ?");
$stmt->execute([(int)date('m'), (int)date('Y')]);
$month_budget = (float)$stmt->fetchColumn();
$budget_pct = $month_budget > 0 ? min(100, round($month_expenses / $month_budget * 100)) : 0;

// Top 5 clients by revenue
$stmt = $pdo->query("SELECT c.name, COALESCE(SUM(r.amount),0) as total FROM receipts r JOIN clients c ON r.client_id = c.id GROUP BY c.id ORDER BY total DESC LIMIT 5");
$top_clients = $stmt->fetchAll();

// Recent activity
$stmt = $pdo->query("
    (SELECT 'Receipt' as type, ref_number, amount as value, date, 'success' as color FROM receipts ORDER BY created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'Invoice' as type, ref_number, total as value, date, 'info' as color FROM invoices ORDER BY created_at DESC LIMIT 5)
    ORDER BY date DESC LIMIT 10
");
$recent_activity = $stmt->fetchAll();

// Chart data - last 6 months
$chart_labels = [];
$chart_revenue = [];
$chart_expenses = [];
for ($i = 5; $i >= 0; $i--) {
    $m = (int)date('m', strtotime("-{$i} months"));
    $y = (int)date('Y', strtotime("-{$i} months"));
    $chart_labels[] = date('M Y', strtotime("-{$i} months"));

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE MONTH(date)=? AND YEAR(date)=?");
    $stmt->execute([$m, $y]);
    $chart_revenue[] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM monthly_expenses WHERE period_month=? AND period_year=?");
    $stmt->execute([$m, $y]);
    $chart_expenses[] = (float)$stmt->fetchColumn();
}

// Auto-update overdue invoices
$pdo->query("UPDATE invoices SET status = 'overdue' WHERE due_date < CURDATE() AND status IN ('sent','partially_paid')");

include __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="kpi-value"><?= format_rwf($revenue_month) ?></div>
                    <div class="kpi-label">Revenue This Month</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <div class="kpi-value"><?= (int)$outstanding['cnt'] ?></div>
                    <div class="kpi-label">Outstanding (<?= format_rwf($outstanding['total']) ?>)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-cart-check"></i></div>
                <div>
                    <div class="kpi-value"><?= $pending_pos ?></div>
                    <div class="kpi-label">Pending POs</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon <?= $low_stock > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' ?>"><i class="bi bi-exclamation-triangle"></i></div>
                <div>
                    <div class="kpi-value"><?= $low_stock ?></div>
                    <div class="kpi-label">Low Stock Items</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon <?= $expiring > 0 ? 'bg-warning bg-opacity-10 text-warning' : 'bg-secondary bg-opacity-10 text-secondary' ?>"><i class="bi bi-shield-exclamation"></i></div>
                <div>
                    <div class="kpi-value"><?= $expiring ?></div>
                    <div class="kpi-label">Contracts Expiring (30d)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="kpi-value"><?= $pending_pc ?></div>
                    <div class="kpi-label">Petty Cash Pending</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-12 col-xl-6">
        <div class="card kpi-card">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="kpi-label">Monthly Expenses vs Budget</span>
                    <span class="small fw-bold"><?= format_rwf($month_expenses) ?> / <?= format_rwf($month_budget) ?></span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar <?= $budget_pct > 90 ? 'bg-danger' : ($budget_pct > 70 ? 'bg-warning' : 'bg-success') ?>" style="width: <?= $budget_pct ?>%"></div>
                </div>
                <div class="text-end small text-muted mt-1"><?= $budget_pct ?>%</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Revenue vs Expenses (Last 6 Months)</h6></div>
            <div class="card-body"><canvas id="revenueChart" height="100"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-people me-2"></i>Top Clients by Revenue</h6></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Client</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                        <?php foreach ($top_clients as $tc): ?>
                        <tr><td class="small"><?= e($tc['name']) ?></td><td class="text-end small fw-bold"><?= format_rwf($tc['total']) ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($top_clients)): ?>
                        <tr><td colspan="2" class="text-muted text-center py-3">No data yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activity</h6></div>
            <div class="card-body p-0">
                <?php if (empty($recent_activity)): ?>
                <div class="empty-state py-4"><i class="bi bi-inbox"></i><p>No recent activity</p></div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_activity as $act): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="activity-dot bg-<?= e($act['color']) ?>"></span>
                            <strong><?= e($act['type']) ?></strong>
                            <span class="text-muted"><?= e($act['ref_number']) ?></span>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold"><?= format_rwf($act['value']) ?></div>
                            <small class="text-muted"><?= format_date($act['date']) ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('revenueChart');
if (ctx) {
    new Chart(ctx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                { label: 'Revenue', data: <?= json_encode($chart_revenue) ?>, backgroundColor: 'rgba(40,167,69,0.7)', borderRadius: 4 },
                { label: 'Expenses', data: <?= json_encode($chart_expenses) ?>, backgroundColor: 'rgba(233,69,96,0.7)', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return 'RWF ' + v.toLocaleString(); } } } }
        }
    });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

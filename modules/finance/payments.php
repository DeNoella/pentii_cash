<?php
$page_title = 'Payments';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('payments');

$filter_type = $_GET['type'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build incoming query (receipts)
$incoming_where = "1=1";
$incoming_params = [];
if ($search) {
    $incoming_where .= " AND (r.ref_number LIKE ? OR c.name LIKE ?)";
    $incoming_params[] = "%$search%";
    $incoming_params[] = "%$search%";
}
if ($date_from) { $incoming_where .= " AND r.date >= ?"; $incoming_params[] = $date_from; }
if ($date_to) { $incoming_where .= " AND r.date <= ?"; $incoming_params[] = $date_to; }

// Build outgoing query (proofs_of_payment where type=outgoing, or supplier payments)
$outgoing_where = "1=1";
$outgoing_params = [];
if ($search) {
    $outgoing_where .= " AND (p.ref_number LIKE ? OR p.paid_to LIKE ?)";
    $outgoing_params[] = "%$search%";
    $outgoing_params[] = "%$search%";
}
if ($date_from) { $outgoing_where .= " AND p.date >= ?"; $outgoing_params[] = $date_from; }
if ($date_to) { $outgoing_where .= " AND p.date <= ?"; $outgoing_params[] = $date_to; }

// Summaries
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(r.amount),0) FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $incoming_where");
    $stmt->execute($incoming_params);
    $total_incoming = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM proofs_of_payment p WHERE p.type='outgoing' AND $outgoing_where");
    $stmt->execute($outgoing_params);
    $total_outgoing = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $total_incoming = 0;
    $total_outgoing = 0;
}
$net = $total_incoming - $total_outgoing;

// Combined query using UNION for pagination
if ($filter_type === 'incoming') {
    $count_sql = "SELECT COUNT(*) FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $incoming_where";
    $count_params = $incoming_params;
} elseif ($filter_type === 'outgoing') {
    $count_sql = "SELECT COUNT(*) FROM proofs_of_payment p WHERE p.type='outgoing' AND $outgoing_where";
    $count_params = $outgoing_params;
} else {
    $count_sql = "SELECT (SELECT COUNT(*) FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $incoming_where) + (SELECT COUNT(*) FROM proofs_of_payment p WHERE p.type='outgoing' AND $outgoing_where)";
    $count_params = array_merge($incoming_params, $outgoing_params);
}

$pagination = paginate($pdo, $count_sql, $count_params);

// Fetch rows
$rows = [];
if ($filter_type === 'incoming' || $filter_type === 'all') {
    $stmt = $pdo->prepare("SELECT r.id, r.date, r.ref_number, 'incoming' as pay_type, c.name as party, r.amount, r.payment_method FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $incoming_where ORDER BY r.date DESC");
    $stmt->execute($incoming_params);
    $rows = array_merge($rows, $stmt->fetchAll());
}
if ($filter_type === 'outgoing' || $filter_type === 'all') {
    $stmt = $pdo->prepare("SELECT p.id, p.date, p.ref_number, 'outgoing' as pay_type, p.paid_to as party, p.amount, p.payment_method FROM proofs_of_payment p WHERE p.type='outgoing' AND $outgoing_where ORDER BY p.date DESC");
    $stmt->execute($outgoing_params);
    $rows = array_merge($rows, $stmt->fetchAll());
}

// Sort combined by date desc
usort($rows, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

// Apply pagination manually
$rows = array_slice($rows, $pagination['offset'], $pagination['per_page']);

include __DIR__ . '/../../includes/header.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-success">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1"><i class="bi bi-arrow-down-circle text-success me-1"></i>Total Incoming</h6>
                <h4 class="text-success mb-0"><?= format_rwf($total_incoming) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-danger">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1"><i class="bi bi-arrow-up-circle text-danger me-1"></i>Total Outgoing</h6>
                <h4 class="text-danger mb-0"><?= format_rwf($total_outgoing) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-<?= $net >= 0 ? 'primary' : 'warning' ?>">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1"><i class="bi bi-wallet2 me-1"></i>Net</h6>
                <h4 class="text-<?= $net >= 0 ? 'primary' : 'warning' ?> mb-0"><?= format_rwf($net) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>" style="width:180px;">
        <select name="type" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="all" <?= $filter_type === 'all' ? 'selected' : '' ?>>All Payments</option>
            <option value="incoming" <?= $filter_type === 'incoming' ? 'selected' : '' ?>>Incoming</option>
            <option value="outgoing" <?= $filter_type === 'outgoing' ? 'selected' : '' ?>>Outgoing</option>
        </select>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($date_from) ?>" style="width:auto;" placeholder="From">
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($date_to) ?>" style="width:auto;" placeholder="To">
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
    </form>
</div>

<!-- Payments Table -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Ref#</th>
                    <th>Type</th>
                    <th>From/To</th>
                    <th class="text-end">Amount</th>
                    <th>Method</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-cash-stack"></i><p>No payments found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= e($row['ref_number']) ?></td>
                    <td>
                        <?php if ($row['pay_type'] === 'incoming'): ?>
                            <span class="badge bg-success">Incoming</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Outgoing</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['party']) ?></td>
                    <td class="text-end fw-bold <?= $row['pay_type'] === 'incoming' ? 'text-success' : 'text-danger' ?>">
                        <?= $row['pay_type'] === 'outgoing' ? '-' : '+' ?><?= format_rwf($row['amount']) ?>
                    </td>
                    <td><?= e(ucwords(str_replace('_', ' ', $row['payment_method']))) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer bg-white"><?= pagination_links($pagination) ?></div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

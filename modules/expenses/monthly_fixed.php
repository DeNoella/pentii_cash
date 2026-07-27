<?php
$page_title = 'Monthly Fixed Expenses';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('expenses');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $expense_type = $_POST['expense_type'];
        $description = trim($_POST['description'] ?? '');
        $amount = (float)$_POST['amount'];
        $period_month = (int)$_POST['period_month'];
        $period_year = (int)$_POST['period_year'];
        $paid = isset($_POST['paid']) ? 1 : 0;
        $paid_date = $paid ? ($_POST['paid_date'] ?: date('Y-m-d')) : null;
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO monthly_expenses (expense_type, description, amount, period_month, period_year, paid, paid_date, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$expense_type, $description, $amount, $period_month, $period_year, $paid, $paid_date, $notes, $_SESSION['user_id']]);
                set_flash('success', 'Expense entry created.');
            } else {
                $eid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE monthly_expenses SET expense_type=?, description=?, amount=?, period_month=?, period_year=?, paid=?, paid_date=?, notes=? WHERE id=?");
                $stmt->execute([$expense_type, $description, $amount, $period_month, $period_year, $paid, $paid_date, $notes, $eid]);
                set_flash('success', 'Expense entry updated.');
            }
            header('Location: monthly_fixed.php');
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM monthly_expenses WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Expense deleted.');
        header('Location: monthly_fixed.php');
        exit;
    }

    if ($post_action === 'mark_paid') {
        $eid = (int)$_POST['id'];
        $pdo->prepare("UPDATE monthly_expenses SET paid=1, paid_date=CURDATE() WHERE id=?")->execute([$eid]);
        set_flash('success', 'Marked as paid.');
        header('Location: monthly_fixed.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

if ($action === 'create' || $action === 'edit'):
    $exp = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM monthly_expenses WHERE id=?");
        $stmt->execute([$id]);
        $exp = $stmt->fetch();
    }
    $expense_types = ['rent' => 'Rent', 'salaries' => 'Salaries', 'lunch' => 'Lunch', 'freelancers' => 'Freelancers', 'electricity' => 'Electricity', 'other' => 'Other'];
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Fixed Expense</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($exp): ?><input type="hidden" name="id" value="<?= $exp['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Expense Type</label>
                    <select name="expense_type" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($expense_types as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (($exp['expense_type'] ?? '') === $k) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control" value="<?= e($exp['description'] ?? '') ?>" placeholder="Details about this expense">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Amount (RWF)</label>
                    <input type="number" name="amount" class="form-control" value="<?= e($exp['amount'] ?? 0) ?>" min="0" step="1" required>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label">Month</label>
                    <select name="period_month" class="form-select" required>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= (($exp['period_month'] ?? (int)date('m')) == $m) ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Year</label>
                    <input type="number" name="period_year" class="form-control" value="<?= e($exp['period_year'] ?? date('Y')) ?>" min="2020" max="2030" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <div class="form-check mt-2">
                        <input type="checkbox" name="paid" class="form-check-input" id="paidCheck" <?= ($exp && $exp['paid']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="paidCheck">Paid</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Paid Date</label>
                    <input type="date" name="paid_date" class="form-control" value="<?= e($exp['paid_date'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" class="form-control" value="<?= e($exp['notes'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
            <a href="monthly_fixed.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $filter_month = (int)($_GET['month'] ?? date('m'));
    $filter_year = (int)($_GET['year'] ?? date('Y'));
    $search = trim($_GET['search'] ?? '');

    $where = "e.period_month = ? AND e.period_year = ?";
    $params = [$filter_month, $filter_year];
    if ($search) {
        $where .= " AND (e.expense_type LIKE ? OR e.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM monthly_expenses e WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT e.* FROM monthly_expenses e WHERE $where ORDER BY e.expense_type, e.id LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Summary by type
    $stmt = $pdo->prepare("SELECT expense_type, SUM(amount) as total, SUM(CASE WHEN paid=1 THEN amount ELSE 0 END) as paid_total, COUNT(*) as cnt FROM monthly_expenses WHERE period_month=? AND period_year=? GROUP BY expense_type ORDER BY expense_type");
    $stmt->execute([$filter_month, $filter_year]);
    $type_summary = $stmt->fetchAll();

    $grand_total = array_sum(array_column($type_summary, 'total'));
    $grand_paid = array_sum(array_column($type_summary, 'paid_total'));

    $expense_labels = ['rent' => 'Rent', 'salaries' => 'Salaries', 'lunch' => 'Lunch', 'freelancers' => 'Freelancers', 'electricity' => 'Electricity', 'other' => 'Other'];
?>

<!-- Summary Cards -->
<?php if (!empty($type_summary)): ?>
<div class="row g-3 mb-4">
    <?php foreach ($type_summary as $ts): ?>
    <div class="col-md-2">
        <div class="card">
            <div class="card-body text-center py-2">
                <small class="text-muted"><?= e($expense_labels[$ts['expense_type']] ?? ucfirst($ts['expense_type'])) ?></small>
                <h6 class="mb-0"><?= format_rwf($ts['total']) ?></h6>
                <small class="<?= $ts['paid_total'] >= $ts['total'] ? 'text-success' : 'text-warning' ?>"><?= $ts['paid_total'] >= $ts['total'] ? 'All Paid' : format_rwf($ts['total'] - $ts['paid_total']) . ' unpaid' ?></small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-primary">
            <div class="card-body text-center py-2">
                <small class="text-muted">Total Expenses (<?= date('F', mktime(0,0,0,$filter_month,1)) ?> <?= $filter_year ?>)</small>
                <h4 class="text-primary mb-0"><?= format_rwf($grand_total) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-<?= $grand_paid >= $grand_total ? 'success' : 'warning' ?>">
            <div class="card-body text-center py-2">
                <small class="text-muted">Unpaid</small>
                <h4 class="text-<?= $grand_paid >= $grand_total ? 'success' : 'warning' ?> mb-0"><?= format_rwf($grand_total - $grand_paid) ?></h4>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>" style="width:180px;">
        <select name="month" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $filter_month === $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
            <?php endfor; ?>
        </select>
        <input type="number" name="year" class="form-control form-control-sm" style="width:100px;" value="<?= $filter_year ?>" min="2020" max="2030" onchange="this.form.submit()">
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
    </form>
    <a href="monthly_fixed.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Expense</a>
</div>

<!-- Expenses Table -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th>Period</th>
                    <th>Status</th>
                    <th>Paid Date</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-calendar-check"></i><p>No expenses for this period</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($expense_labels[$row['expense_type']] ?? ucfirst($row['expense_type'])) ?></td>
                    <td><?= e($row['description'] ?? '') ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td><?= date('M', mktime(0,0,0,$row['period_month'],1)) ?> <?= $row['period_year'] ?></td>
                    <td>
                        <?php if ($row['paid']): ?>
                            <span class="badge bg-success">Paid</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Unpaid</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $row['paid_date'] ? format_date($row['paid_date']) : '-' ?></td>
                    <td><small><?= e($row['notes'] ?? '') ?></small></td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if (!$row['paid']): ?>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mark_paid">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-success btn-action" title="Mark as Paid" data-confirm="Mark as paid?"><i class="bi bi-check-lg"></i></button>
                            </form>
                            <?php endif; ?>
                            <a href="monthly_fixed.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this expense?"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer bg-white"><?= pagination_links($pagination) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

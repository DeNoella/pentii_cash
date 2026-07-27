<?php
$page_title = 'Budget Management';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('budget');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $period_month = (int)$_POST['period_month'];
        $period_year = (int)$_POST['period_year'];
        $department = trim($_POST['department']);
        $category = trim($_POST['category']);
        $budgeted_amount = (float)$_POST['budgeted_amount'];
        $actual_amount = (float)$_POST['actual_amount'];
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO budgets (period_month, period_year, department, category, budgeted_amount, actual_amount, notes, created_by) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$period_month, $period_year, $department, $category, $budgeted_amount, $actual_amount, $notes, $_SESSION['user_id']]);
                set_flash('success', 'Budget entry created.');
            } else {
                $bid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE budgets SET period_month=?, period_year=?, department=?, category=?, budgeted_amount=?, actual_amount=?, notes=? WHERE id=?");
                $stmt->execute([$period_month, $period_year, $department, $category, $budgeted_amount, $actual_amount, $notes, $bid]);
                set_flash('success', 'Budget entry updated.');
            }
            header('Location: budget.php');
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM budgets WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Budget entry deleted.');
        header('Location: budget.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

if ($action === 'create' || $action === 'edit'):
    $b = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM budgets WHERE id=?");
        $stmt->execute([$id]);
        $b = $stmt->fetch();
    }
    $departments = ['Design', 'Production', 'Operations', 'Media', 'Finance', 'Legal', 'Procurement', 'Administration'];
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Budget Entry</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($b): ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label">Month</label>
                    <select name="period_month" class="form-select" required>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= (($b['period_month'] ?? (int)date('m')) == $m) ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Year</label>
                    <input type="number" name="period_year" class="form-control" value="<?= e($b['period_year'] ?? date('Y')) ?>" min="2020" max="2030" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d ?>" <?= (($b['department'] ?? '') === $d) ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" class="form-control" value="<?= e($b['category'] ?? '') ?>" required placeholder="e.g. Salaries, Equipment, Marketing">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Budgeted Amount (RWF)</label>
                    <input type="number" name="budgeted_amount" class="form-control" value="<?= e($b['budgeted_amount'] ?? 0) ?>" min="0" step="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Actual Amount (RWF)</label>
                    <input type="number" name="actual_amount" class="form-control" value="<?= e($b['actual_amount'] ?? 0) ?>" min="0" step="1">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" class="form-control" value="<?= e($b['notes'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
            <a href="budget.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    // Filters
    $filter_month = (int)($_GET['month'] ?? date('m'));
    $filter_year = (int)($_GET['year'] ?? date('Y'));
    $search = trim($_GET['search'] ?? '');

    $where = "b.period_month = ? AND b.period_year = ?";
    $params = [$filter_month, $filter_year];
    if ($search) {
        $where .= " AND (b.department LIKE ? OR b.category LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM budgets b WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT b.* FROM budgets b WHERE $where ORDER BY b.department, b.category LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Department summary
    $stmt = $pdo->prepare("SELECT department, SUM(budgeted_amount) as total_budgeted, SUM(actual_amount) as total_actual FROM budgets WHERE period_month=? AND period_year=? GROUP BY department ORDER BY department");
    $stmt->execute([$filter_month, $filter_year]);
    $dept_summary = $stmt->fetchAll();
?>

<!-- Department Summary -->
<?php if (!empty($dept_summary)): ?>
<div class="row g-3 mb-4">
    <?php foreach ($dept_summary as $ds):
        $pct = $ds['total_budgeted'] > 0 ? round(($ds['total_actual'] / $ds['total_budgeted']) * 100) : 0;
        $bar_color = $pct > 100 ? 'danger' : ($pct > 80 ? 'warning' : 'success');
    ?>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="mb-1"><?= e($ds['department']) ?></h6>
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>Actual: <?= format_rwf($ds['total_actual']) ?></span>
                    <span>Budget: <?= format_rwf($ds['total_budgeted']) ?></span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-<?= $bar_color ?>" style="width: <?= min($pct, 100) ?>%"></div>
                </div>
                <small class="text-<?= $bar_color ?>"><?= $pct ?>% utilized</small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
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
    <a href="budget.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Entry</a>
</div>

<!-- Budget Table -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Category</th>
                    <th class="text-end">Budgeted</th>
                    <th class="text-end">Actual</th>
                    <th>Utilization</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-piggy-bank"></i><p>No budget entries for this period</p></div></td></tr>
                <?php else: foreach ($rows as $row):
                    $pct = $row['budgeted_amount'] > 0 ? round(($row['actual_amount'] / $row['budgeted_amount']) * 100) : 0;
                    $bar_color = $pct > 100 ? 'danger' : ($pct > 80 ? 'warning' : 'success');
                ?>
                <tr>
                    <td><?= e($row['department']) ?></td>
                    <td><?= e($row['category']) ?></td>
                    <td class="text-end"><?= format_rwf($row['budgeted_amount']) ?></td>
                    <td class="text-end"><?= format_rwf($row['actual_amount']) ?></td>
                    <td style="min-width:120px;">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-<?= $bar_color ?>" style="width: <?= min($pct, 100) ?>%"></div>
                        </div>
                        <small class="text-<?= $bar_color ?>"><?= $pct ?>%</small>
                    </td>
                    <td><small><?= e($row['notes'] ?? '') ?></small></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="budget.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this budget entry?"><i class="bi bi-trash"></i></button>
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

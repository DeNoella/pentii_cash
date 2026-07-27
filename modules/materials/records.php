<?php
$page_title = 'Material Records';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('materials');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $name = trim($_POST['name']);
        $unit = trim($_POST['unit']);
        $category = trim($_POST['category']);
        $reorder_level = (int)$_POST['reorder_level'];
        $current_stock = (float)$_POST['current_stock'];
        $unit_cost = (float)$_POST['unit_cost'];
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO materials (name, unit, category, reorder_level, current_stock, unit_cost, notes) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$name, $unit, $category, $reorder_level, $current_stock, $unit_cost, $notes]);
                $mid = $pdo->lastInsertId();
                set_flash('success', 'Material created.');
            } else {
                $mid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE materials SET name=?, unit=?, category=?, reorder_level=?, current_stock=?, unit_cost=?, notes=? WHERE id=?");
                $stmt->execute([$name, $unit, $category, $reorder_level, $current_stock, $unit_cost, $notes, $mid]);
                set_flash('success', 'Material updated.');
            }
            header('Location: records.php');
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM materials WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Material deleted.');
        header('Location: records.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

if ($action === 'create' || $action === 'edit'):
    $m = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM materials WHERE id=?");
        $stmt->execute([$id]);
        $m = $stmt->fetch();
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Material</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($m): ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?= e($m['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Unit</label>
                    <select name="unit" class="form-select" required>
                        <?php foreach (['piece','kg','meter','liter','roll','sheet','box','pack','sqm','unit'] as $u): ?>
                        <option value="<?= $u ?>" <?= (($m['unit'] ?? '') === $u) ? 'selected' : '' ?>><?= ucfirst($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" class="form-control" value="<?= e($m['category'] ?? '') ?>" required placeholder="e.g. Raw Materials, Ink, Paper">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Reorder Level</label>
                    <input type="number" name="reorder_level" class="form-control" value="<?= e($m['reorder_level'] ?? 10) ?>" min="0" required>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Current Stock</label>
                    <input type="number" name="current_stock" class="form-control" value="<?= e($m['current_stock'] ?? 0) ?>" min="0" step="0.01" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Unit Cost (RWF)</label>
                    <input type="number" name="unit_cost" class="form-control" value="<?= e($m['unit_cost'] ?? 0) ?>" min="0" step="1" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" class="form-control" value="<?= e($m['notes'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Material</button>
            <a href="records.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $search = trim($_GET['search'] ?? '');
    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (m.name LIKE ? OR m.category LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM materials m WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT m.* FROM materials m WHERE $where ORDER BY m.name LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Total stock value
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(current_stock * unit_cost), 0) FROM materials m WHERE $where");
    $stmt->execute($params);
    $total_value = (float)$stmt->fetchColumn();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search materials..." value="<?= e($search) ?>">
    </form>
    <div class="d-flex align-items-center gap-3">
        <span class="text-muted small">Total Value: <strong><?= format_rwf($total_value) ?></strong></span>
        <a href="records.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Material</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th class="text-end">Reorder Level</th>
                    <th class="text-end">Current Stock</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Stock Value</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-box-seam"></i><p>No materials found</p></div></td></tr>
                <?php else: foreach ($rows as $row):
                    $is_low = $row['current_stock'] <= $row['reorder_level'];
                    $stock_value = $row['current_stock'] * $row['unit_cost'];
                ?>
                <tr class="<?= $is_low ? 'table-danger' : '' ?>">
                    <td>
                        <?= e($row['name']) ?>
                        <?php if ($is_low): ?><i class="bi bi-exclamation-triangle-fill text-danger ms-1" title="Low stock"></i><?php endif; ?>
                    </td>
                    <td><?= e($row['category']) ?></td>
                    <td><?= e(ucfirst($row['unit'])) ?></td>
                    <td class="text-end"><?= number_format($row['reorder_level']) ?></td>
                    <td class="text-end fw-bold <?= $is_low ? 'text-danger' : '' ?>"><?= number_format($row['current_stock'], 2) ?></td>
                    <td class="text-end"><?= format_rwf($row['unit_cost']) ?></td>
                    <td class="text-end"><?= format_rwf($stock_value) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="records.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <a href="<?= base_url('modules/materials/stock_movements.php?action=create&material_id=' . $row['id']) ?>" class="btn btn-sm btn-outline-primary btn-action" title="Record Movement"><i class="bi bi-arrow-left-right"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this material?"><i class="bi bi-trash"></i></button>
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

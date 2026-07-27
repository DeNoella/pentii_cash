<?php
$page_title = 'Stock Movements';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('materials');

$action = $_GET['action'] ?? 'list';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create') {
        $material_id = (int)$_POST['material_id'];
        $type = $_POST['type']; // in, out, adjustment
        $qty = (float)$_POST['quantity'];
        $notes = trim($_POST['notes'] ?? '');
        $reference = trim($_POST['reference'] ?? '');

        try {
            $pdo->beginTransaction();

            // Insert stock movement
            $stmt = $pdo->prepare("INSERT INTO stock_movements (material_id, type, qty, reference, notes, created_by) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$material_id, $type, $qty, $reference, $notes, $_SESSION['user_id']]);

            // Update material current_stock
            if ($type === 'in') {
                $pdo->prepare("UPDATE materials SET current_stock = current_stock + ? WHERE id=?")->execute([$qty, $material_id]);
            } elseif ($type === 'out') {
                $pdo->prepare("UPDATE materials SET current_stock = current_stock - ? WHERE id=?")->execute([$qty, $material_id]);
            } else {
                // adjustment: set to exact quantity
                $pdo->prepare("UPDATE materials SET current_stock = ? WHERE id=?")->execute([$qty, $material_id]);
            }

            $pdo->commit();
            set_flash('success', 'Stock movement recorded and stock updated.');
            header('Location: stock_movements.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }
}

// Load materials for form
$materials = $pdo->query("SELECT id, name, unit, current_stock FROM materials ORDER BY name")->fetchAll();

include __DIR__ . '/../../includes/header.php';

if ($action === 'create'):
    $prefill_material = (int)($_GET['material_id'] ?? 0);
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0">Record Stock Movement</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Material</label>
                    <select name="material_id" class="form-select" required>
                        <option value="">Select Material</option>
                        <?php foreach ($materials as $mat): ?>
                        <option value="<?= $mat['id'] ?>" <?= $prefill_material == $mat['id'] ? 'selected' : '' ?>><?= e($mat['name']) ?> (Stock: <?= number_format($mat['current_stock'], 2) ?> <?= e($mat['unit']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select" required>
                        <option value="in">Stock In</option>
                        <option value="out">Stock Out</option>
                        <option value="adjustment">Adjustment</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="0.01" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Reference</label>
                    <input type="text" name="reference" class="form-control" placeholder="PO number, delivery note, etc.">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" class="form-control" placeholder="Reason for movement">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Record Movement</button>
            <a href="stock_movements.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $search = trim($_GET['search'] ?? '');
    $filter_material = (int)($_GET['material_id'] ?? 0);
    $filter_type = $_GET['move_type'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';

    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (m.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($filter_material) { $where .= " AND sm.material_id = ?"; $params[] = $filter_material; }
    if ($filter_type) { $where .= " AND sm.type = ?"; $params[] = $filter_type; }
    if ($date_from) { $where .= " AND DATE(sm.created_at) >= ?"; $params[] = $date_from; }
    if ($date_to) { $where .= " AND DATE(sm.created_at) <= ?"; $params[] = $date_to; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM stock_movements sm JOIN materials m ON sm.material_id=m.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT sm.*, m.name as material_name, m.unit, u.name as created_by_name FROM stock_movements sm JOIN materials m ON sm.material_id=m.id LEFT JOIN users u ON sm.created_by=u.id WHERE $where ORDER BY sm.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>

<!-- Filters -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>" style="width:150px;">
        <select name="material_id" class="form-select form-select-sm" style="width:auto;">
            <option value="">All Materials</option>
            <?php foreach ($materials as $mat): ?>
            <option value="<?= $mat['id'] ?>" <?= $filter_material == $mat['id'] ? 'selected' : '' ?>><?= e($mat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="move_type" class="form-select form-select-sm" style="width:auto;">
            <option value="">All Types</option>
            <option value="in" <?= $filter_type === 'in' ? 'selected' : '' ?>>Stock In</option>
            <option value="out" <?= $filter_type === 'out' ? 'selected' : '' ?>>Stock Out</option>
            <option value="adjustment" <?= $filter_type === 'adjustment' ? 'selected' : '' ?>>Adjustment</option>
        </select>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($date_from) ?>" style="width:auto;">
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($date_to) ?>" style="width:auto;">
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
    </form>
    <a href="stock_movements.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Movement</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Material</th>
                    <th>Type</th>
                    <th class="text-end">Quantity</th>
                    <th>Reference</th>
                    <th>Notes</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-arrow-left-right"></i><p>No stock movements</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= format_datetime($row['created_at']) ?></td>
                    <td><?= e($row['material_name']) ?></td>
                    <td>
                        <?php if ($row['type'] === 'in'): ?>
                            <span class="badge bg-success">In</span>
                        <?php elseif ($row['type'] === 'out'): ?>
                            <span class="badge bg-danger">Out</span>
                        <?php else: ?>
                            <span class="badge bg-info">Adjustment</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-bold"><?= number_format($row['qty'], 2) ?> <?= e($row['unit']) ?></td>
                    <td><?= e($row['reference'] ?? '') ?></td>
                    <td><small><?= e($row['notes'] ?? '') ?></small></td>
                    <td><?= e($row['created_by_name'] ?? '') ?></td>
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

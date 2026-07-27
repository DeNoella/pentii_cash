<?php
$page_title = 'Inventory';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('stock');

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';

$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (m.name LIKE ? OR m.category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter === 'low') {
    $where .= " AND m.current_stock <= m.reorder_level";
} elseif ($filter === 'healthy') {
    $where .= " AND m.current_stock > m.reorder_level";
}

$pagination = paginate($pdo, "SELECT COUNT(*) FROM materials m WHERE $where", $params);
$stmt = $pdo->prepare("SELECT m.* FROM materials m WHERE $where ORDER BY m.name LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Summary stats
$stmt = $pdo->prepare("SELECT COALESCE(SUM(current_stock * unit_cost), 0) FROM materials m WHERE $where");
$stmt->execute($params);
$total_valuation = (float)$stmt->fetchColumn();

$total_items = (int)$pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
$low_stock_items = (int)$pdo->query("SELECT COUNT(*) FROM materials WHERE current_stock <= reorder_level")->fetchColumn();
$healthy_items = $total_items - $low_stock_items;

include __DIR__ . '/../../includes/header.php';
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Total Valuation</h6>
                <h4 class="text-primary mb-0"><?= format_rwf($total_valuation) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Total Items</h6>
                <h4 class="mb-0"><?= $total_items ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Healthy Stock</h6>
                <h4 class="text-success mb-0"><?= $healthy_items ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Low Stock</h6>
                <h4 class="text-danger mb-0"><?= $low_stock_items ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search materials..." value="<?= e($search) ?>" style="width:200px;">
        <select name="filter" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Stock</option>
            <option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>Low Stock Only</option>
            <option value="healthy" <?= $filter === 'healthy' ? 'selected' : '' ?>>Healthy Only</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
    </form>
    <div class="d-flex gap-2">
        <a href="<?= base_url('modules/materials/stock_movements.php?action=create') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-left-right me-1"></i>Record Movement</a>
        <a href="<?= base_url('modules/materials/records.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-gear me-1"></i>Manage Materials</a>
    </div>
</div>

<!-- Inventory Table -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th class="text-end">Reorder Level</th>
                    <th class="text-end">Current Stock</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Stock Value</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-archive"></i><p>No inventory items found</p></div></td></tr>
                <?php else: foreach ($rows as $row):
                    $is_low = $row['current_stock'] <= $row['reorder_level'];
                    $stock_value = $row['current_stock'] * $row['unit_cost'];
                ?>
                <tr class="<?= $is_low ? 'table-danger' : '' ?>">
                    <td>
                        <strong><?= e($row['name']) ?></strong>
                        <?php if ($is_low): ?><i class="bi bi-exclamation-triangle-fill text-danger ms-1"></i><?php endif; ?>
                    </td>
                    <td><?= e($row['category']) ?></td>
                    <td><?= e(ucfirst($row['unit'])) ?></td>
                    <td class="text-end"><?= number_format($row['reorder_level']) ?></td>
                    <td class="text-end fw-bold <?= $is_low ? 'text-danger' : 'text-success' ?>"><?= number_format($row['current_stock'], 2) ?></td>
                    <td class="text-end"><?= format_rwf($row['unit_cost']) ?></td>
                    <td class="text-end"><?= format_rwf($stock_value) ?></td>
                    <td>
                        <?php if ($is_low): ?>
                            <span class="badge bg-danger">Low</span>
                        <?php else: ?>
                            <span class="badge bg-success">OK</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= base_url('modules/materials/stock_movements.php?action=create&material_id=' . $row['id']) ?>" class="btn btn-sm btn-outline-primary btn-action" title="Record Movement"><i class="bi bi-arrow-left-right"></i></a>
                            <a href="<?= base_url('modules/materials/stock_movements.php?material_id=' . $row['id']) ?>" class="btn btn-sm btn-outline-secondary btn-action" title="View History"><i class="bi bi-clock-history"></i></a>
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>

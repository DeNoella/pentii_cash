<?php
$page_title = 'Supply Contracts';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('supply_contracts');

$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? '';

$where = "c.party_type = 'supplier'";
$params = [];
if ($search) {
    $where .= " AND (c.ref_number LIKE ? OR c.title LIKE ? OR c.party_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status_filter) {
    $where .= " AND c.status = ?";
    $params[] = $status_filter;
}

$pagination = paginate($pdo, "SELECT COUNT(*) FROM contracts c WHERE $where", $params);
$stmt = $pdo->prepare("SELECT c.* FROM contracts c WHERE $where ORDER BY c.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Check for expiring contracts
$expiring = $pdo->query("SELECT COUNT(*) FROM contracts WHERE party_type='supplier' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status IN ('active','expiring_soon')")->fetchColumn();

include __DIR__ . '/../../includes/header.php';
?>

<?php if ($expiring > 0): ?>
<div class="alert alert-warning d-flex align-items-center mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong><?= $expiring ?></strong> supplier contract(s) expiring within 30 days.
    <a href="<?= base_url('modules/legal/contracts.php?party_type=supplier&status=expiring_soon') ?>" class="ms-2">View in Legal</a>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search contracts..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['active','expiring_soon','expired','terminated','draft'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="<?= base_url('modules/legal/contracts.php?action=create&party_type=supplier') ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Contract</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Ref#</th>
                    <th>Title</th>
                    <th>Supplier</th>
                    <th>Start</th>
                    <th>End</th>
                    <th class="text-end">Value</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark-ruled"></i><p>No supply contracts found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['ref_number']) ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['party_name']) ?></td>
                    <td><?= format_date($row['start_date']) ?></td>
                    <td><?= format_date($row['end_date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['value'] ?? 0) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <a href="<?= base_url('modules/legal/contracts.php?action=view&id=' . $row['id']) ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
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

<div class="mt-3">
    <a href="<?= base_url('modules/legal/contracts.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-shield-check me-1"></i>Full Contract Management (Legal)</a>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

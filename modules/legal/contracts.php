<?php
$page_title = 'Contracts';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('contracts');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Auto-detect and update expiring_soon contracts
try {
    $pdo->exec("UPDATE contracts SET status='expiring_soon' WHERE status='active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $pdo->exec("UPDATE contracts SET status='expired' WHERE status IN ('active','expiring_soon') AND end_date < CURDATE()");
} catch (Exception $e) {}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $title = trim($_POST['title']);
        $party_name = trim($_POST['party_name']);
        $party_type = $_POST['party_type'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $value = (float)$_POST['value'];
        $status = $_POST['status'] ?? 'draft';
        $file_path = trim($_POST['file_path'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        // Handle file upload
        if (isset($_FILES['contract_file']) && $_FILES['contract_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../assets/uploads/contracts/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $ext = pathinfo($_FILES['contract_file']['name'], PATHINFO_EXTENSION);
            $filename = 'contract_' . time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['contract_file']['tmp_name'], $upload_dir . $filename);
            $file_path = 'assets/uploads/contracts/' . $filename;
        }

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-CON', 'contracts');
                $stmt = $pdo->prepare("INSERT INTO contracts (ref_number, title, party_name, party_type, start_date, end_date, value, status, file_path, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $title, $party_name, $party_type, $start_date, $end_date, $value, $status, $file_path, $notes, $_SESSION['user_id']]);
                $cid = $pdo->lastInsertId();
                set_flash('success', 'Contract created: ' . $ref);
                header('Location: contracts.php?action=view&id=' . $cid);
                exit;
            } else {
                $cid = (int)$_POST['id'];
                // Keep existing file if no new upload
                if (empty($file_path)) {
                    $stmt = $pdo->prepare("SELECT file_path FROM contracts WHERE id=?");
                    $stmt->execute([$cid]);
                    $file_path = $stmt->fetchColumn() ?: '';
                }
                $stmt = $pdo->prepare("UPDATE contracts SET title=?, party_name=?, party_type=?, start_date=?, end_date=?, value=?, status=?, file_path=?, notes=? WHERE id=?");
                $stmt->execute([$title, $party_name, $party_type, $start_date, $end_date, $value, $status, $file_path, $notes, $cid]);
                set_flash('success', 'Contract updated.');
                header('Location: contracts.php?action=view&id=' . $cid);
                exit;
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM contracts WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Contract deleted.');
        header('Location: contracts.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $cid = (int)$_POST['id'];
        $new_status = $_POST['new_status'];
        $pdo->prepare("UPDATE contracts SET status=? WHERE id=?")->execute([$new_status, $cid]);
        set_flash('success', 'Status updated.');
        header('Location: contracts.php?action=view&id=' . $cid);
        exit;
    }
}

// Count expiring for alert
$expiring_count = (int)$pdo->query("SELECT COUNT(*) FROM contracts WHERE status='expiring_soon'")->fetchColumn();

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT c.*, u.name as created_by_name FROM contracts c LEFT JOIN users u ON c.created_by=u.id WHERE c.id=?");
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if (!$c) { echo '<div class="alert alert-danger">Contract not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $days_left = null;
    if ($c['end_date']) {
        $days_left = (int)((strtotime($c['end_date']) - time()) / 86400);
    }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="contracts.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <a href="contracts.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php if ($c['status'] === 'draft'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="new_status" value="active"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Activate</button></form>
        <?php endif; ?>
        <?php if (in_array($c['status'], ['active','expiring_soon'])): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="new_status" value="terminated"><button class="btn btn-sm btn-danger"><i class="bi bi-x-lg me-1"></i>Terminate</button></form>
        <?php endif; ?>
    </div>
</div>

<?php if ($days_left !== null && $days_left >= 0 && $days_left <= 30 && in_array($c['status'], ['active','expiring_soon'])): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i>This contract expires in <strong><?= $days_left ?></strong> day(s) on <?= format_date($c['end_date']) ?>.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><?= e($c['ref_number']) ?></h5>
                <h6 class="text-muted"><?= e($c['title']) ?></h6>
                <p class="mb-1"><strong>Party:</strong> <?= e($c['party_name']) ?></p>
                <p class="mb-1"><strong>Party Type:</strong> <?= e(ucfirst($c['party_type'])) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($c['created_by_name'] ?? '') ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Start:</strong> <?= format_date($c['start_date']) ?></p>
                <p class="mb-1"><strong>End:</strong> <?= format_date($c['end_date']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($c['status']) ?></p>
                <h4 class="text-primary mt-2"><?= format_rwf($c['value']) ?></h4>
            </div>
        </div>
        <?php if ($c['file_path']): ?>
        <hr>
        <p><strong>Document:</strong> <a href="<?= base_url(e($c['file_path'])) ?>" target="_blank"><i class="bi bi-file-earmark me-1"></i>View File</a></p>
        <?php endif; ?>
        <?php if ($c['notes']): ?>
        <hr>
        <p><strong>Notes:</strong> <?= nl2br(e($c['notes'])) ?></p>
        <?php endif; ?>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $c = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM contracts WHERE id=?");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
    }
    $prefill_party_type = $_GET['party_type'] ?? ($c['party_type'] ?? 'client');
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Contract</h6></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($c): ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" value="<?= e($c['title'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Party Name</label>
                    <input type="text" name="party_name" class="form-control" value="<?= e($c['party_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Party Type</label>
                    <select name="party_type" class="form-select" required>
                        <?php foreach (['client','supplier','partner','employee','other'] as $pt): ?>
                        <option value="<?= $pt ?>" <?= ($prefill_party_type === $pt) ? 'selected' : '' ?>><?= ucfirst($pt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= e($c['start_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= e($c['end_date'] ?? date('Y-m-d', strtotime('+1 year'))) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Contract Value (RWF)</label>
                    <input type="number" name="value" class="form-control" value="<?= e($c['value'] ?? 0) ?>" min="0" step="1">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['draft','active','expiring_soon','expired','terminated'] as $s): ?>
                        <option value="<?= $s ?>" <?= (($c['status'] ?? 'draft') === $s) ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Contract File</label>
                    <input type="file" name="contract_file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png">
                    <?php if ($c && $c['file_path']): ?>
                    <small class="text-muted">Current: <a href="<?= base_url(e($c['file_path'])) ?>" target="_blank"><?= e(basename($c['file_path'])) ?></a></small>
                    <?php endif; ?>
                    <input type="hidden" name="file_path" value="">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= e($c['notes'] ?? '') ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Contract</button>
            <a href="contracts.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $party_type_filter = $_GET['party_type'] ?? '';

    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (c.ref_number LIKE ? OR c.title LIKE ? OR c.party_name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($status_filter) { $where .= " AND c.status = ?"; $params[] = $status_filter; }
    if ($party_type_filter) { $where .= " AND c.party_type = ?"; $params[] = $party_type_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM contracts c WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT c.* FROM contracts c WHERE $where ORDER BY c.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>

<?php if ($expiring_count > 0): ?>
<div class="alert alert-warning d-flex align-items-center mb-3">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong><?= $expiring_count ?></strong> contract(s) expiring within 30 days!
    <a href="contracts.php?status=expiring_soon" class="btn btn-sm btn-warning ms-3">View Expiring</a>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>" style="width:180px;">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft','active','expiring_soon','expired','terminated'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="party_type" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach (['client','supplier','partner','employee','other'] as $pt): ?>
            <option value="<?= $pt ?>" <?= $party_type_filter === $pt ? 'selected' : '' ?>><?= ucfirst($pt) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="contracts.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Contract</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Ref#</th>
                    <th>Title</th>
                    <th>Party</th>
                    <th>Type</th>
                    <th>Start</th>
                    <th>End</th>
                    <th class="text-end">Value</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-file-earmark-ruled"></i><p>No contracts found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="contracts.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['party_name']) ?></td>
                    <td><?= e(ucfirst($row['party_type'])) ?></td>
                    <td><?= format_date($row['start_date']) ?></td>
                    <td><?= format_date($row['end_date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['value'] ?? 0) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="contracts.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="contracts.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this contract?"><i class="bi bi-trash"></i></button>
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

<?php
$page_title = 'Petty Cash';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

$user = current_user();
$is_admin_finance = in_array($user['role'], ['admin', 'finance']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $amount = (float)$_POST['amount'];
        $purpose = trim($_POST['purpose']);
        $category = trim($_POST['category'] ?? '');
        $date = $_POST['date'];
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-PC', 'petty_cash');
                $stmt = $pdo->prepare("INSERT INTO petty_cash (ref_number, requested_by, amount, purpose, category, date, status, notes) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $_SESSION['user_id'], $amount, $purpose, $category, $date, 'pending', $notes]);
                $pc_id = $pdo->lastInsertId();
            } else {
                $pc_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE petty_cash SET amount=?, purpose=?, category=?, date=?, notes=? WHERE id=? AND status='pending'");
                $stmt->execute([$amount, $purpose, $category, $date, $notes, $pc_id]);
            }
            set_flash('success', 'Petty cash request ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: petty_cash.php?action=view&id=' . $pc_id);
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM petty_cash WHERE id=? AND status='pending'")->execute([(int)$_POST['id']]);
        set_flash('success', 'Petty cash request deleted.');
        header('Location: petty_cash.php');
        exit;
    }

    if ($post_action === 'update_status' && $is_admin_finance) {
        $new_status = $_POST['new_status'];
        $pc_id = (int)$_POST['id'];
        $update_fields = "status=?";
        $update_params = [$new_status];

        if ($new_status === 'approved' || $new_status === 'rejected') {
            $update_fields .= ", approved_by=?, approved_at=NOW()";
            $update_params[] = $_SESSION['user_id'];
        }
        if ($new_status === 'disbursed') {
            $update_fields .= ", disbursed_by=?, disbursed_at=NOW()";
            $update_params[] = $_SESSION['user_id'];
        }

        $update_params[] = $pc_id;
        $pdo->prepare("UPDATE petty_cash SET $update_fields WHERE id=?")->execute($update_params);
        set_flash('success', 'Status updated.');
        header('Location: petty_cash.php?action=view&id=' . $pc_id);
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT pc.*, u.name as requested_by_name, ua.name as approved_by_name, ud.name as disbursed_by_name FROM petty_cash pc JOIN users u ON pc.requested_by=u.id LEFT JOIN users ua ON pc.approved_by=ua.id LEFT JOIN users ud ON pc.disbursed_by=ud.id WHERE pc.id=?");
    $stmt->execute([$id]);
    $pc = $stmt->fetch();
    if (!$pc) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="petty_cash.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/petty_cash_voucher.php?id=' . $pc['id'])) ?>
        <?php if ($pc['status'] === 'pending' && $pc['requested_by'] == $_SESSION['user_id']): ?>
        <a href="petty_cash.php?action=edit&id=<?= $pc['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <?php if ($pc['status'] === 'pending' && $is_admin_finance): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $pc['id'] ?>"><input type="hidden" name="new_status" value="approved"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $pc['id'] ?>"><input type="hidden" name="new_status" value="rejected"><button class="btn btn-sm btn-danger"><i class="bi bi-x-lg me-1"></i>Reject</button></form>
        <?php endif; ?>
        <?php if ($pc['status'] === 'approved' && $is_admin_finance): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $pc['id'] ?>"><input type="hidden" name="new_status" value="disbursed"><button class="btn btn-sm btn-primary"><i class="bi bi-cash me-1"></i>Mark Disbursed</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><?= e($pc['ref_number']) ?></h5>
                <p class="mb-1"><strong>Requested By:</strong> <?= e($pc['requested_by_name']) ?></p>
                <p class="mb-1"><strong>Purpose:</strong> <?= e($pc['purpose']) ?></p>
                <p class="mb-1"><strong>Category:</strong> <?= e($pc['category']) ?></p>
                <p class="mb-1"><strong>Date:</strong> <?= format_date($pc['date']) ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($pc['status']) ?></p>
                <h3 class="mt-2"><?= format_rwf($pc['amount']) ?></h3>
                <p class="text-muted small"><?= rwf_in_words($pc['amount']) ?></p>
                <?php if ($pc['approved_by_name']): ?><p class="mb-1"><strong>Approved By:</strong> <?= e($pc['approved_by_name']) ?> <?= $pc['approved_at'] ? '(' . format_datetime($pc['approved_at']) . ')' : '' ?></p><?php endif; ?>
                <?php if ($pc['disbursed_by_name']): ?><p class="mb-1"><strong>Disbursed By:</strong> <?= e($pc['disbursed_by_name']) ?> <?= $pc['disbursed_at'] ? '(' . format_datetime($pc['disbursed_at']) . ')' : '' ?></p><?php endif; ?>
            </div>
        </div>
        <?php if ($pc['notes']): ?><hr><p><strong>Notes:</strong> <?= nl2br(e($pc['notes'])) ?></p><?php endif; ?>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $pc = null;
    if ($action === 'edit' && $id) { $stmt = $pdo->prepare("SELECT * FROM petty_cash WHERE id=? AND status='pending'"); $stmt->execute([$id]); $pc = $stmt->fetch(); }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Petty Cash Request</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($pc): ?><input type="hidden" name="id" value="<?= $pc['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3"><label class="form-label">Amount (RWF)</label><input type="number" name="amount" class="form-control" value="<?= e($pc['amount'] ?? '') ?>" min="1" required></div>
                <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($pc['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach (['Transport','Office Supplies','Meals','Communication','Maintenance','Utilities','Other'] as $cat): ?>
                        <option value="<?= $cat ?>" <?= ($pc && $pc['category'] === $cat) ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Purpose</label><input type="text" name="purpose" class="form-control" value="<?= e($pc['purpose'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control" value="<?= e($pc['notes'] ?? '') ?>"></div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Submit Request</button>
            <a href="petty_cash.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (pc.ref_number LIKE ? OR pc.purpose LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND pc.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM petty_cash pc JOIN users u ON pc.requested_by=u.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT pc.*, u.name as requested_by_name FROM petty_cash pc JOIN users u ON pc.requested_by=u.id WHERE $where ORDER BY pc.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['pending','approved','rejected','disbursed'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="petty_cash.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Petty Cash Request</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Requested By</th><th>Purpose</th><th>Category</th><th>Date</th><th class="text-end">Amount</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-wallet2"></i><p>No petty cash requests</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="petty_cash.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['requested_by_name']) ?></td>
                    <td><?= e($row['purpose']) ?></td>
                    <td><?= e($row['category']) ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="petty_cash.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <?php if ($row['status'] === 'pending'): ?>
                            <a href="petty_cash.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                            <?= print_button(base_url('print/petty_cash_voucher.php?id=' . $row['id'])) ?>
                            <?php if ($row['status'] === 'pending'): ?>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete?"><i class="bi bi-trash"></i></button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?><div class="card-footer bg-white"><?= pagination_links($pagination) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

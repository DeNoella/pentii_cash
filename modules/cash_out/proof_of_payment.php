<?php
$page_title = 'Proofs of Payment';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $type = $_POST['type'];
        $date = $_POST['date'];
        $amount = (float)$_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $reference = trim($_POST['reference'] ?? '');
        $paid_by = trim($_POST['paid_by'] ?? '');
        $paid_to = trim($_POST['paid_to'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-POP', 'proofs_of_payment');
                $stmt = $pdo->prepare("INSERT INTO proofs_of_payment (ref_number, type, created_by, date, amount, payment_method, reference, paid_by, paid_to, notes) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $type, $_SESSION['user_id'], $date, $amount, $payment_method, $reference, $paid_by, $paid_to, $notes]);
                $pop_id = $pdo->lastInsertId();
            } else {
                $pop_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE proofs_of_payment SET type=?, date=?, amount=?, payment_method=?, reference=?, paid_by=?, paid_to=?, notes=? WHERE id=?");
                $stmt->execute([$type, $date, $amount, $payment_method, $reference, $paid_by, $paid_to, $notes, $pop_id]);
            }
            set_flash('success', 'Proof of Payment ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: proof_of_payment.php?action=view&id=' . $pop_id);
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM proofs_of_payment WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Proof of Payment deleted.');
        header('Location: proof_of_payment.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT p.*, u.name as created_by_name FROM proofs_of_payment p LEFT JOIN users u ON p.created_by=u.id WHERE p.id=?");
    $stmt->execute([$id]);
    $pop = $stmt->fetch();
    if (!$pop) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="proof_of_payment.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <a href="proof_of_payment.php?action=edit&id=<?= $pop['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><?= e($pop['ref_number']) ?></h5>
                <p class="mb-1"><strong>Type:</strong> <span class="badge bg-<?= $pop['type'] === 'incoming' ? 'success' : 'danger' ?>"><?= ucfirst(e($pop['type'])) ?></span></p>
                <p class="mb-1"><strong>Date:</strong> <?= format_date($pop['date']) ?></p>
                <p class="mb-1"><strong>Payment Method:</strong> <?= e(ucwords(str_replace('_', ' ', $pop['payment_method']))) ?></p>
                <?php if ($pop['reference']): ?><p class="mb-1"><strong>Reference:</strong> <?= e($pop['reference']) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Paid By:</strong> <?= e($pop['paid_by']) ?></p>
                <p class="mb-1"><strong>Paid To:</strong> <?= e($pop['paid_to']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($pop['created_by_name']) ?></p>
                <h3 class="mt-3 <?= $pop['type'] === 'incoming' ? 'text-success' : 'text-danger' ?>"><?= format_rwf($pop['amount']) ?></h3>
                <p class="text-muted small"><?= rwf_in_words($pop['amount']) ?></p>
            </div>
        </div>
        <?php if ($pop['notes']): ?><hr><p><strong>Notes:</strong> <?= nl2br(e($pop['notes'])) ?></p><?php endif; ?>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $pop = null;
    if ($action === 'edit' && $id) { $stmt = $pdo->prepare("SELECT * FROM proofs_of_payment WHERE id=?"); $stmt->execute([$id]); $pop = $stmt->fetch(); }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Proof of Payment</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($pop): ?><input type="hidden" name="id" value="<?= $pop['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select" required>
                        <option value="incoming" <?= ($pop && $pop['type'] === 'incoming') ? 'selected' : '' ?>>Incoming</option>
                        <option value="outgoing" <?= ($pop && $pop['type'] === 'outgoing') ? 'selected' : '' ?>>Outgoing</option>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($pop['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Amount (RWF)</label><input type="number" name="amount" class="form-control" value="<?= e($pop['amount'] ?? '') ?>" min="1" required></div>
                <div class="col-md-3">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                        <?php foreach (['cash'=>'Cash','bank_transfer'=>'Bank Transfer','mtn_momo'=>'MTN MoMo','airtel_money'=>'Airtel Money','cheque'=>'Cheque'] as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= ($pop && $pop['payment_method'] === $k) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Reference</label><input type="text" name="reference" class="form-control" value="<?= e($pop['reference'] ?? '') ?>" placeholder="Transaction/Cheque ref"></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3"><label class="form-label">Paid By</label><input type="text" name="paid_by" class="form-control" value="<?= e($pop['paid_by'] ?? '') ?>" required></div>
                <div class="col-md-3"><label class="form-label">Paid To</label><input type="text" name="paid_to" class="form-control" value="<?= e($pop['paid_to'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control" value="<?= e($pop['notes'] ?? '') ?>"></div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Proof of Payment</button>
            <a href="proof_of_payment.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $type_filter = $_GET['type'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (p.ref_number LIKE ? OR p.paid_by LIKE ? OR p.paid_to LIKE ? OR p.reference LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($type_filter) { $where .= " AND p.type = ?"; $params[] = $type_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM proofs_of_payment p WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT p.* FROM proofs_of_payment p WHERE $where ORDER BY p.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="type" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Types</option>
            <option value="incoming" <?= $type_filter === 'incoming' ? 'selected' : '' ?>>Incoming</option>
            <option value="outgoing" <?= $type_filter === 'outgoing' ? 'selected' : '' ?>>Outgoing</option>
        </select>
    </form>
    <a href="proof_of_payment.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Proof of Payment</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Type</th><th>Date</th><th>Paid By</th><th>Paid To</th><th>Method</th><th class="text-end">Amount</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-credit-card"></i><p>No proofs of payment found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="proof_of_payment.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><span class="badge bg-<?= $row['type'] === 'incoming' ? 'success' : 'danger' ?>"><?= ucfirst(e($row['type'])) ?></span></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= e($row['paid_by']) ?></td>
                    <td><?= e($row['paid_to']) ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', $row['payment_method']))) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="proof_of_payment.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="proof_of_payment.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete?"><i class="bi bi-trash"></i></button></form>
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

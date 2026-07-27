<?php
$page_title = 'Requisitions';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $department = trim($_POST['department']);
        $purpose = trim($_POST['purpose']);
        $date = $_POST['date'];
        $status = $_POST['status'] ?? 'pending';
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        $estimated_total = 0;
        foreach ($items as &$item) {
            $item['estimated_total'] = round((float)$item['qty'] * (float)$item['estimated_cost']);
            $estimated_total += $item['estimated_total'];
        }

        try {
            $pdo->beginTransaction();
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-REQ', 'requisitions');
                $stmt = $pdo->prepare("INSERT INTO requisitions (ref_number, requested_by, department, purpose, date, estimated_total, status, notes) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $_SESSION['user_id'], $department, $purpose, $date, $estimated_total, $status, $notes]);
                $req_id = $pdo->lastInsertId();
            } else {
                $req_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE requisitions SET department=?, purpose=?, date=?, estimated_total=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$department, $purpose, $date, $estimated_total, $status, $notes, $req_id]);
                $pdo->prepare("DELETE FROM requisition_items WHERE requisition_id=?")->execute([$req_id]);
            }

            $istmt = $pdo->prepare("INSERT INTO requisition_items (requisition_id, item_name, qty, unit, estimated_cost, estimated_total) VALUES (?,?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['item_name'] ?? ''))) continue;
                $istmt->execute([$req_id, $item['item_name'], (float)$item['qty'], $item['unit'] ?? 'piece', (float)$item['estimated_cost'], $item['estimated_total']]);
            }
            $pdo->commit();
            set_flash('success', 'Requisition ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: requisition.php?action=view&id=' . $req_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM requisitions WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Requisition deleted.');
        header('Location: requisition.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $new_status = $_POST['new_status'];
        $req_id = (int)$_POST['id'];
        $pdo->prepare("UPDATE requisitions SET status=?, approved_by=?, approved_at=NOW() WHERE id=?")->execute([$new_status, $_SESSION['user_id'], $req_id]);
        set_flash('success', 'Status updated.');
        header('Location: requisition.php?action=view&id=' . $req_id);
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT r.*, u.name as requested_by_name, ua.name as approved_by_name FROM requisitions r JOIN users u ON r.requested_by=u.id LEFT JOIN users ua ON r.approved_by=ua.id WHERE r.id=?");
    $stmt->execute([$id]);
    $req = $stmt->fetch();
    if (!$req) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT * FROM requisition_items WHERE requisition_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="requisition.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?php if ($req['status'] === 'pending'): ?>
        <a href="requisition.php?action=edit&id=<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $req['id'] ?>"><input type="hidden" name="new_status" value="approved"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $req['id'] ?>"><input type="hidden" name="new_status" value="rejected"><button class="btn btn-sm btn-danger"><i class="bi bi-x-lg me-1"></i>Reject</button></form>
        <?php endif; ?>
        <?php if ($req['status'] === 'approved'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $req['id'] ?>"><input type="hidden" name="new_status" value="fulfilled"><button class="btn btn-sm btn-primary"><i class="bi bi-check-circle me-1"></i>Mark Fulfilled</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($req['ref_number']) ?></h5>
                <p class="mb-1"><strong>Requested By:</strong> <?= e($req['requested_by_name']) ?></p>
                <p class="mb-1"><strong>Department:</strong> <?= e($req['department']) ?></p>
                <p class="mb-1"><strong>Purpose:</strong> <?= e($req['purpose']) ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($req['date']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($req['status']) ?></p>
                <?php if ($req['approved_by_name']): ?><p class="mb-1"><strong>Reviewed By:</strong> <?= e($req['approved_by_name']) ?> <?= $req['approved_at'] ? '(' . format_datetime($req['approved_at']) . ')' : '' ?></p><?php endif; ?>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>#</th><th>Item</th><th>Qty</th><th>Unit</th><th class="text-end">Est. Cost</th><th class="text-end">Est. Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($item['item_name']) ?></td>
                    <td><?= e($item['qty']) ?></td>
                    <td><?= e($item['unit']) ?></td>
                    <td class="text-end"><?= format_rwf($item['estimated_cost']) ?></td>
                    <td class="text-end"><?= format_rwf($item['estimated_total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row">
            <div class="col-md-6">
                <?php if ($req['notes']): ?><p><strong>Notes:</strong> <?= nl2br(e($req['notes'])) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6">
                <table class="table table-sm" style="max-width:300px;margin-left:auto;">
                    <tr class="fw-bold"><td>Estimated Total</td><td class="text-end"><?= format_rwf($req['estimated_total']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $req = null; $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM requisitions WHERE id=?"); $stmt->execute([$id]); $req = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM requisition_items WHERE requisition_id=?"); $istmt->execute([$id]); $items = $istmt->fetchAll();
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Requisition</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($req): ?><input type="hidden" name="id" value="<?= $req['id'] ?>"><?php endif; ?>
            <input type="hidden" name="status" value="<?= e($req['status'] ?? 'pending') ?>">

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach (['Administration','Finance','Operations','Procurement','Design','Media','Legal','Production'] as $d): ?>
                        <option value="<?= $d ?>" <?= ($req && $req['department'] === $d) ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($req['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-7"><label class="form-label">Purpose</label><input type="text" name="purpose" class="form-control" value="<?= e($req['purpose'] ?? '') ?>" required></div>
            </div>

            <h6>Items</h6>
            <table class="table line-items-table" id="lineItems">
                <thead><tr><th style="width:35%">Item Name</th><th style="width:10%">Qty</th><th style="width:12%">Unit</th><th style="width:15%">Est. Unit Cost</th><th style="width:15%">Est. Total</th><th style="width:5%"></th></tr></thead>
                <tbody>
                    <?php if (!empty($items)): foreach ($items as $i => $item): ?>
                    <tr>
                        <td><input type="text" name="items[<?= $i ?>][item_name]" class="form-control" value="<?= e($item['item_name']) ?>" required></td>
                        <td><input type="number" name="items[<?= $i ?>][qty]" class="form-control item-qty" value="<?= e($item['qty']) ?>" min="0.01" step="0.01" required></td>
                        <td><input type="text" name="items[<?= $i ?>][unit]" class="form-control" value="<?= e($item['unit']) ?>"></td>
                        <td><input type="number" name="items[<?= $i ?>][estimated_cost]" class="form-control item-price" value="<?= e($item['estimated_cost']) ?>" min="0" required></td>
                        <td><input type="number" name="items[<?= $i ?>][estimated_total]" class="form-control item-total" value="<?= e($item['estimated_total']) ?>" readonly></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td><input type="text" name="items[0][item_name]" class="form-control" required></td>
                        <td><input type="number" name="items[0][qty]" class="form-control item-qty" value="1" min="0.01" step="0.01" required></td>
                        <td><input type="text" name="items[0][unit]" class="form-control" value="piece"></td>
                        <td><input type="number" name="items[0][estimated_cost]" class="form-control item-price" value="0" min="0" required></td>
                        <td><input type="number" name="items[0][estimated_total]" class="form-control item-total" value="0" readonly></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addLineItem('lineItems')"><i class="bi bi-plus-lg me-1"></i>Add Line</button>

            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= e($req['notes'] ?? '') ?></textarea></div>
                <div class="col-md-6">
                    <div class="row g-2 mt-4">
                        <div class="col-6"><label class="form-label small fw-bold">Estimated Total</label><input type="number" id="grand_total" class="form-control fw-bold" value="0" readonly></div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Requisition</button>
            <a href="requisition.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (r.ref_number LIKE ? OR r.department LIKE ? OR r.purpose LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND r.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM requisitions r JOIN users u ON r.requested_by=u.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT r.*, u.name as requested_by_name FROM requisitions r JOIN users u ON r.requested_by=u.id WHERE $where ORDER BY r.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['pending','approved','rejected','fulfilled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="requisition.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Requisition</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Requested By</th><th>Department</th><th>Purpose</th><th>Date</th><th class="text-end">Est. Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clipboard"></i><p>No requisitions found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="requisition.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['requested_by_name']) ?></td>
                    <td><?= e($row['department']) ?></td>
                    <td><?= e(mb_strimwidth($row['purpose'], 0, 40, '...')) ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['estimated_total']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="requisition.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <?php if ($row['status'] === 'pending'): ?>
                            <a href="requisition.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this requisition?"><i class="bi bi-trash"></i></button></form>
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

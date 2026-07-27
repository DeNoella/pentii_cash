<?php
$page_title = 'Supplier Invoices';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/quick_add_supplier.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $supplier_id = (int)$_POST['supplier_id'];
        $po_id = (int)($_POST['po_id'] ?? 0) ?: null;
        $date = $_POST['date'];
        $due_date = $_POST['due_date'];
        $total = (float)$_POST['total'];
        $status = $_POST['status'] ?? 'pending';
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-SI', 'supplier_invoices');
                $stmt = $pdo->prepare("INSERT INTO supplier_invoices (ref_number, supplier_id, po_id, created_by, date, due_date, total, status, notes) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $supplier_id, $po_id, $_SESSION['user_id'], $date, $due_date, $total, $status, $notes]);
                $si_id = $pdo->lastInsertId();
            } else {
                $si_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE supplier_invoices SET supplier_id=?, po_id=?, date=?, due_date=?, total=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$supplier_id, $po_id, $date, $due_date, $total, $status, $notes, $si_id]);
            }
            set_flash('success', 'Supplier Invoice ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: supplier_invoice.php?action=view&id=' . $si_id);
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM supplier_invoices WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Supplier Invoice deleted.');
        header('Location: supplier_invoice.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $pdo->prepare("UPDATE supplier_invoices SET status=? WHERE id=?")->execute([$_POST['new_status'], (int)$_POST['id']]);
        set_flash('success', 'Status updated.');
        header('Location: supplier_invoice.php?action=view&id=' . (int)$_POST['id']);
        exit;
    }
}

$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
$purchase_orders = $pdo->query("SELECT id, ref_number FROM purchase_orders ORDER BY id DESC")->fetchAll();
include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT si.*, s.name as supplier_name, s.address as supplier_address, s.phone as supplier_phone, u.name as created_by_name, po.ref_number as po_ref FROM supplier_invoices si JOIN suppliers s ON si.supplier_id=s.id JOIN users u ON si.created_by=u.id LEFT JOIN purchase_orders po ON si.po_id=po.id WHERE si.id=?");
    $stmt->execute([$id]);
    $si = $stmt->fetch();
    if (!$si) { echo '<div class="alert alert-danger">Supplier Invoice not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="supplier_invoice.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?php if ($si['status'] === 'pending'): ?>
        <a href="supplier_invoice.php?action=edit&id=<?= $si['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $si['id'] ?>"><input type="hidden" name="new_status" value="approved"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button></form>
        <?php endif; ?>
        <?php if ($si['status'] === 'approved'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $si['id'] ?>"><input type="hidden" name="new_status" value="paid"><button class="btn btn-sm btn-primary"><i class="bi bi-cash me-1"></i>Mark Paid</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($si['ref_number']) ?></h5>
                <p class="mb-1"><strong>Supplier:</strong> <?= e($si['supplier_name']) ?></p>
                <?php if ($si['supplier_address']): ?><p class="mb-1"><strong>Address:</strong> <?= e($si['supplier_address']) ?></p><?php endif; ?>
                <?php if ($si['supplier_phone']): ?><p class="mb-1"><strong>Phone:</strong> <?= e($si['supplier_phone']) ?></p><?php endif; ?>
                <?php if ($si['po_ref']): ?><p class="mb-1"><strong>Purchase Order:</strong> <a href="purchase_order.php?action=view&id=<?= $si['po_id'] ?>"><?= e($si['po_ref']) ?></a></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($si['date']) ?></p>
                <p class="mb-1"><strong>Due Date:</strong> <?= format_date($si['due_date']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($si['status']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($si['created_by_name']) ?></p>
                <h3 class="mt-3"><?= format_rwf($si['total']) ?></h3>
            </div>
        </div>
        <?php if ($si['notes']): ?><hr><p><strong>Notes:</strong> <?= nl2br(e($si['notes'])) ?></p><?php endif; ?>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $si = null;
    if ($action === 'edit' && $id) { $stmt = $pdo->prepare("SELECT * FROM supplier_invoices WHERE id=?"); $stmt->execute([$id]); $si = $stmt->fetch(); }
    $prefill_po = (int)($_GET['po_id'] ?? ($si['po_id'] ?? 0));
    $prefill_supplier = 0;
    if ($prefill_po && !$si) {
        $po_data = $pdo->prepare("SELECT supplier_id, total FROM purchase_orders WHERE id=?");
        $po_data->execute([$prefill_po]);
        $po_row = $po_data->fetch();
        if ($po_row) { $prefill_supplier = $po_row['supplier_id']; }
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Supplier Invoice</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($si): ?><input type="hidden" name="id" value="<?= $si['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= (($si && $si['supplier_id'] == $s['id']) || $prefill_supplier == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Purchase Order (optional)</label>
                    <select name="po_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($purchase_orders as $po): ?>
                        <option value="<?= $po['id'] ?>" <?= (($si && $si['po_id'] == $po['id']) || $prefill_po == $po['id']) ? 'selected' : '' ?>><?= e($po['ref_number']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($si['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e($si['due_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Total (RWF)</label><input type="number" name="total" class="form-control" value="<?= e($si['total'] ?? ($po_row['total'] ?? 0)) ?>" min="0" required></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['pending','approved','paid'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($si && $si['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-9"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control" value="<?= e($si['notes'] ?? '') ?>"></div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Supplier Invoice</button>
            <a href="supplier_invoice.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (si.ref_number LIKE ? OR s.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND si.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM supplier_invoices si JOIN suppliers s ON si.supplier_id=s.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT si.*, s.name as supplier_name, po.ref_number as po_ref FROM supplier_invoices si JOIN suppliers s ON si.supplier_id=s.id LEFT JOIN purchase_orders po ON si.po_id=po.id WHERE $where ORDER BY si.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['pending','approved','paid'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="supplier_invoice.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Supplier Invoice</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Supplier</th><th>PO</th><th>Date</th><th>Due</th><th class="text-end">Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>No supplier invoices found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr class="<?= ($row['status'] !== 'paid' && $row['due_date'] < date('Y-m-d')) ? 'table-danger' : '' ?>">
                    <td><a href="supplier_invoice.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= $row['po_ref'] ? e($row['po_ref']) : '-' ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= format_date($row['due_date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="supplier_invoice.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="supplier_invoice.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this supplier invoice?"><i class="bi bi-trash"></i></button></form>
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

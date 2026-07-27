<?php
$page_title = 'Supplier Delivery Notes';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $po_id = (int)($_POST['po_id'] ?? 0) ?: null;
        $supplier_id = (int)$_POST['supplier_id'];
        $date = $_POST['date'];
        $delivered_by = trim($_POST['delivered_by'] ?? '');
        $received_by = trim($_POST['received_by'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        try {
            $pdo->beginTransaction();
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-SDN', 'supplier_delivery_notes');
                $stmt = $pdo->prepare("INSERT INTO supplier_delivery_notes (ref_number, po_id, supplier_id, created_by, date, delivered_by, received_by, status, notes) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $po_id, $supplier_id, $_SESSION['user_id'], $date, $delivered_by, $received_by, $status, $notes]);
                $dn_id = $pdo->lastInsertId();
            } else {
                $dn_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE supplier_delivery_notes SET po_id=?, supplier_id=?, date=?, delivered_by=?, received_by=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$po_id, $supplier_id, $date, $delivered_by, $received_by, $status, $notes, $dn_id]);
                $pdo->prepare("DELETE FROM supplier_delivery_note_items WHERE delivery_note_id=?")->execute([$dn_id]);
            }

            $istmt = $pdo->prepare("INSERT INTO supplier_delivery_note_items (delivery_note_id, description, qty, unit, notes) VALUES (?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['description'] ?? ''))) continue;
                $istmt->execute([$dn_id, $item['description'], (float)$item['qty'], $item['unit'] ?? 'piece', $item['notes'] ?? '']);
            }
            $pdo->commit();
            set_flash('success', 'Supplier Delivery Note saved.');
            header('Location: delivery_note.php?action=view&id=' . $dn_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM supplier_delivery_notes WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Delivery note deleted.');
        header('Location: delivery_note.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $pdo->prepare("UPDATE supplier_delivery_notes SET status=? WHERE id=?")->execute([$_POST['new_status'], (int)$_POST['id']]);
        set_flash('success', 'Status updated.');
        header('Location: delivery_note.php?action=view&id=' . (int)$_POST['id']);
        exit;
    }
}

$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
$purchase_orders = $pdo->query("SELECT id, ref_number, supplier_id FROM purchase_orders ORDER BY id DESC")->fetchAll();
include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT d.*, s.name as supplier_name, s.address as supplier_address, u.name as created_by_name, po.ref_number as po_ref FROM supplier_delivery_notes d JOIN suppliers s ON d.supplier_id=s.id JOIN users u ON d.created_by=u.id LEFT JOIN purchase_orders po ON d.po_id=po.id WHERE d.id=?");
    $stmt->execute([$id]);
    $dn = $stmt->fetch();
    if (!$dn) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT * FROM supplier_delivery_note_items WHERE delivery_note_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="delivery_note.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?php if ($dn['status'] === 'pending'): ?>
        <a href="delivery_note.php?action=edit&id=<?= $dn['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $dn['id'] ?>"><input type="hidden" name="new_status" value="received"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Mark Received</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($dn['ref_number']) ?></h5>
                <p class="mb-1"><strong>Supplier:</strong> <?= e($dn['supplier_name']) ?></p>
                <?php if ($dn['supplier_address']): ?><p class="mb-1"><strong>Address:</strong> <?= e($dn['supplier_address']) ?></p><?php endif; ?>
                <?php if ($dn['po_ref']): ?><p class="mb-1"><strong>Purchase Order:</strong> <a href="purchase_order.php?action=view&id=<?= $dn['po_id'] ?>"><?= e($dn['po_ref']) ?></a></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($dn['date']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($dn['status']) ?></p>
                <p class="mb-1"><strong>Delivered By:</strong> <?= e($dn['delivered_by']) ?></p>
                <p class="mb-1"><strong>Received By:</strong> <?= e($dn['received_by']) ?></p>
            </div>
        </div>
        <table class="table table-bordered">
            <thead class="table-light"><tr><th>#</th><th>Description</th><th>Qty</th><th>Unit</th><th>Notes</th></tr></thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                <tr><td><?= $i+1 ?></td><td><?= e($item['description']) ?></td><td><?= e($item['qty']) ?></td><td><?= e($item['unit']) ?></td><td><?= e($item['notes']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($dn['notes']): ?><p><strong>Notes:</strong> <?= nl2br(e($dn['notes'])) ?></p><?php endif; ?>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $dn = null; $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM supplier_delivery_notes WHERE id=?"); $stmt->execute([$id]); $dn = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM supplier_delivery_note_items WHERE delivery_note_id=?"); $istmt->execute([$id]); $items = $istmt->fetchAll();
    }
    // Pre-fill from PO
    $po_id_param = (int)($_GET['po_id'] ?? ($dn['po_id'] ?? 0));
    $po_items = [];
    $prefill_supplier = 0;
    if ($po_id_param && empty($items)) {
        $po_data = $pdo->prepare("SELECT * FROM purchase_orders WHERE id=?"); $po_data->execute([$po_id_param]); $po_row = $po_data->fetch();
        if ($po_row) {
            $prefill_supplier = $po_row['supplier_id'];
            $po_items_stmt = $pdo->prepare("SELECT description, qty, unit FROM po_items WHERE po_id=?");
            $po_items_stmt->execute([$po_id_param]);
            $po_items = $po_items_stmt->fetchAll();
        }
    }
    $use_items = !empty($items) ? $items : $po_items;
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Supplier Delivery Note</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($dn): ?><input type="hidden" name="id" value="<?= $dn['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= (($dn && $dn['supplier_id'] == $s['id']) || $prefill_supplier == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Purchase Order</label>
                    <select name="po_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($purchase_orders as $po): ?>
                        <option value="<?= $po['id'] ?>" <?= (($dn && $dn['po_id'] == $po['id']) || $po_id_param == $po['id']) ? 'selected' : '' ?>><?= e($po['ref_number']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($dn['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Delivered By</label><input type="text" name="delivered_by" class="form-control" value="<?= e($dn['delivered_by'] ?? '') ?>"></div>
                <div class="col-md-2"><label class="form-label">Received By</label><input type="text" name="received_by" class="form-control" value="<?= e($dn['received_by'] ?? '') ?>"></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['pending','received','returned'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($dn && $dn['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h6>Items</h6>
            <table class="table line-items-table" id="lineItems">
                <thead><tr><th style="width:40%">Description</th><th style="width:15%">Qty</th><th style="width:15%">Unit</th><th style="width:25%">Notes</th><th style="width:5%"></th></tr></thead>
                <tbody>
                    <?php if (!empty($use_items)): foreach ($use_items as $i => $item): ?>
                    <tr>
                        <td><input type="text" name="items[<?= $i ?>][description]" class="form-control" value="<?= e($item['description']) ?>" required></td>
                        <td><input type="number" name="items[<?= $i ?>][qty]" class="form-control" value="<?= e($item['qty']) ?>" min="0.01" step="0.01"></td>
                        <td><input type="text" name="items[<?= $i ?>][unit]" class="form-control" value="<?= e($item['unit']) ?>"></td>
                        <td><input type="text" name="items[<?= $i ?>][notes]" class="form-control" value="<?= e($item['notes'] ?? '') ?>"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td><input type="text" name="items[0][description]" class="form-control" required></td>
                        <td><input type="number" name="items[0][qty]" class="form-control" value="1" min="0.01" step="0.01"></td>
                        <td><input type="text" name="items[0][unit]" class="form-control" value="piece"></td>
                        <td><input type="text" name="items[0][notes]" class="form-control"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addLineItem('lineItems')"><i class="bi bi-plus-lg me-1"></i>Add Line</button>

            <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($dn['notes'] ?? '') ?></textarea></div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
            <a href="delivery_note.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (d.ref_number LIKE ? OR s.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND d.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM supplier_delivery_notes d JOIN suppliers s ON d.supplier_id=s.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT d.*, s.name as supplier_name, po.ref_number as po_ref FROM supplier_delivery_notes d JOIN suppliers s ON d.supplier_id=s.id LEFT JOIN purchase_orders po ON d.po_id=po.id WHERE $where ORDER BY d.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['pending','received','returned'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="delivery_note.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Supplier Delivery Note</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Supplier</th><th>PO</th><th>Date</th><th>Delivered By</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-truck"></i><p>No supplier delivery notes</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="delivery_note.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= $row['po_ref'] ? e($row['po_ref']) : '-' ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= e($row['delivered_by']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="delivery_note.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="delivery_note.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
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

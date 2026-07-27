<?php
$page_title = 'Purchase Orders';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/quick_add_supplier.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $supplier_id = (int)$_POST['supplier_id'];
        $date = $_POST['date'];
        $expected_date = $_POST['expected_date'] ?? null;
        $notes = trim($_POST['notes'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $items = $_POST['items'] ?? [];

        $subtotal = 0;
        foreach ($items as &$item) {
            $item['total'] = round((float)$item['qty'] * (float)$item['unit_price']);
            $subtotal += $item['total'];
        }

        try {
            $pdo->beginTransaction();
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-PO', 'purchase_orders');
                $stmt = $pdo->prepare("INSERT INTO purchase_orders (ref_number, supplier_id, created_by, date, expected_date, total, status, notes) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $supplier_id, $_SESSION['user_id'], $date, $expected_date, $subtotal, $status, $notes]);
                $po_id = $pdo->lastInsertId();
            } else {
                $po_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE purchase_orders SET supplier_id=?, date=?, expected_date=?, total=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$supplier_id, $date, $expected_date, $subtotal, $status, $notes, $po_id]);
                $pdo->prepare("DELETE FROM po_items WHERE po_id=?")->execute([$po_id]);
            }

            $istmt = $pdo->prepare("INSERT INTO po_items (po_id, material_id, description, qty, unit, unit_price, total) VALUES (?,?,?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['description'] ?? ''))) continue;
                $material_id = !empty($item['material_id']) ? (int)$item['material_id'] : null;
                $istmt->execute([$po_id, $material_id, $item['description'], (float)$item['qty'], $item['unit'] ?? 'piece', (float)$item['unit_price'], $item['total']]);
            }
            $pdo->commit();
            set_flash('success', 'Purchase Order ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: purchase_order.php?action=view&id=' . $po_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM purchase_orders WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Purchase Order deleted.');
        header('Location: purchase_order.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $new_status = $_POST['new_status'];
        $po_id = (int)$_POST['id'];

        if ($new_status === 'received') {
            // Trigger stock_movements IN for each po_item with material_id
            try {
                $pdo->beginTransaction();
                $items_stmt = $pdo->prepare("SELECT * FROM po_items WHERE po_id=? AND material_id IS NOT NULL");
                $items_stmt->execute([$po_id]);
                $po_items = $items_stmt->fetchAll();

                $po_stmt = $pdo->prepare("SELECT ref_number FROM purchase_orders WHERE id=?");
                $po_stmt->execute([$po_id]);
                $po_ref = $po_stmt->fetchColumn();

                $mv_stmt = $pdo->prepare("INSERT INTO stock_movements (material_id, type, qty, reference, notes, created_by, created_at) VALUES (?,?,?,?,?,?,NOW())");
                foreach ($po_items as $pi) {
                    $mv_stmt->execute([
                        $pi['material_id'],
                        'in',
                        $pi['qty'],
                        $po_ref,
                        'Stock received from PO ' . $po_ref,
                        $_SESSION['user_id']
                    ]);
                }

                $pdo->prepare("UPDATE purchase_orders SET status=? WHERE id=?")->execute([$new_status, $po_id]);
                $pdo->commit();
                set_flash('success', 'PO marked as received. Stock movements created.');
            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash('danger', 'Error: ' . $e->getMessage());
            }
        } else {
            $pdo->prepare("UPDATE purchase_orders SET status=? WHERE id=?")->execute([$new_status, $po_id]);
            set_flash('success', 'Status updated.');
        }
        header('Location: purchase_order.php?action=view&id=' . $po_id);
        exit;
    }
}

$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
$materials = $pdo->query("SELECT id, name, unit FROM materials ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT po.*, s.name as supplier_name, s.address as supplier_address, s.phone as supplier_phone, s.email as supplier_email, u.name as created_by_name FROM purchase_orders po JOIN suppliers s ON po.supplier_id=s.id JOIN users u ON po.created_by=u.id WHERE po.id=?");
    $stmt->execute([$id]);
    $po = $stmt->fetch();
    if (!$po) { echo '<div class="alert alert-danger">Purchase Order not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT pi.*, m.name as material_name FROM po_items pi LEFT JOIN materials m ON pi.material_id=m.id WHERE pi.po_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="purchase_order.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/purchase_order.php?id=' . $po['id'])) ?>
        <?php if (in_array($po['status'], ['draft','sent'])): ?>
        <a href="purchase_order.php?action=edit&id=<?= $po['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <?php if ($po['status'] === 'draft'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $po['id'] ?>"><input type="hidden" name="new_status" value="sent"><button class="btn btn-sm btn-info text-white"><i class="bi bi-send me-1"></i>Mark Sent</button></form>
        <?php endif; ?>
        <?php if (in_array($po['status'], ['sent','partial'])): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $po['id'] ?>"><input type="hidden" name="new_status" value="received"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Mark as Received</button></form>
        <?php endif; ?>
        <?php if (in_array($po['status'], ['draft','sent'])): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $po['id'] ?>"><input type="hidden" name="new_status" value="cancelled"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Cancel</button></form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($po['ref_number']) ?></h5>
                <p class="mb-1"><strong>Supplier:</strong> <?= e($po['supplier_name']) ?></p>
                <?php if ($po['supplier_address']): ?><p class="mb-1"><strong>Address:</strong> <?= e($po['supplier_address']) ?></p><?php endif; ?>
                <?php if ($po['supplier_phone']): ?><p class="mb-1"><strong>Phone:</strong> <?= e($po['supplier_phone']) ?></p><?php endif; ?>
                <?php if ($po['supplier_email']): ?><p class="mb-1"><strong>Email:</strong> <?= e($po['supplier_email']) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($po['date']) ?></p>
                <?php if ($po['expected_date']): ?><p class="mb-1"><strong>Expected:</strong> <?= format_date($po['expected_date']) ?></p><?php endif; ?>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($po['status']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($po['created_by_name']) ?></p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>#</th><th>Description</th><th>Material</th><th>Qty</th><th>Unit</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($item['description']) ?></td>
                    <td><?= $item['material_name'] ? e($item['material_name']) : '<span class="text-muted">-</span>' ?></td>
                    <td><?= e($item['qty']) ?></td>
                    <td><?= e($item['unit']) ?></td>
                    <td class="text-end"><?= format_rwf($item['unit_price']) ?></td>
                    <td class="text-end"><?= format_rwf($item['total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row">
            <div class="col-md-6">
                <?php if ($po['notes']): ?><p><strong>Notes:</strong> <?= nl2br(e($po['notes'])) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6">
                <table class="table table-sm" style="max-width:300px;margin-left:auto;">
                    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= format_rwf($po['total']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $po = null; $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM purchase_orders WHERE id=?"); $stmt->execute([$id]); $po = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM po_items WHERE po_id=?"); $istmt->execute([$id]); $items = $istmt->fetchAll();
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Purchase Order</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($po): ?><input type="hidden" name="id" value="<?= $po['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <div class="input-group">
                        <select name="supplier_id" class="form-select" required>
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ($po && $po['supplier_id'] == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#quickAddSupplierModal" title="Add new supplier"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($po['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Expected Delivery</label><input type="date" name="expected_date" class="form-control" value="<?= e($po['expected_date'] ?? '') ?>"></div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['draft','sent'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($po && $po['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h6>Line Items</h6>
            <table class="table line-items-table" id="lineItems">
                <thead><tr><th style="width:15%">Material</th><th style="width:25%">Description</th><th style="width:10%">Qty</th><th style="width:10%">Unit</th><th style="width:15%">Unit Price</th><th style="width:15%">Total</th><th style="width:5%"></th></tr></thead>
                <tbody>
                    <?php if (!empty($items)): foreach ($items as $i => $item): ?>
                    <tr>
                        <td>
                            <select name="items[<?= $i ?>][material_id]" class="form-select form-select-sm">
                                <option value="">None</option>
                                <?php foreach ($materials as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= ($item['material_id'] == $m['id']) ? 'selected' : '' ?>><?= e($m['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="items[<?= $i ?>][description]" class="form-control" value="<?= e($item['description']) ?>" required></td>
                        <td><input type="number" name="items[<?= $i ?>][qty]" class="form-control item-qty" value="<?= e($item['qty']) ?>" min="0.01" step="0.01" required></td>
                        <td><input type="text" name="items[<?= $i ?>][unit]" class="form-control" value="<?= e($item['unit']) ?>"></td>
                        <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control item-price" value="<?= e($item['unit_price']) ?>" min="0" required></td>
                        <td><input type="number" name="items[<?= $i ?>][total]" class="form-control item-total" value="<?= e($item['total']) ?>" readonly></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td>
                            <select name="items[0][material_id]" class="form-select form-select-sm">
                                <option value="">None</option>
                                <?php foreach ($materials as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= e($m['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="items[0][description]" class="form-control" required></td>
                        <td><input type="number" name="items[0][qty]" class="form-control item-qty" value="1" min="0.01" step="0.01" required></td>
                        <td><input type="text" name="items[0][unit]" class="form-control" value="piece"></td>
                        <td><input type="number" name="items[0][unit_price]" class="form-control item-price" value="0" min="0" required></td>
                        <td><input type="number" name="items[0][total]" class="form-control item-total" value="0" readonly></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addLineItem('lineItems')"><i class="bi bi-plus-lg me-1"></i>Add Line</button>

            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= e($po['notes'] ?? '') ?></textarea></div>
                <div class="col-md-6">
                    <div class="row g-2 mt-4">
                        <div class="col-6"><label class="form-label small fw-bold">Grand Total</label><input type="number" id="grand_total" class="form-control fw-bold" value="0" readonly></div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Purchase Order</button>
            <a href="purchase_order.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (po.ref_number LIKE ? OR s.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND po.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM purchase_orders po JOIN suppliers s ON po.supplier_id=s.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT po.*, s.name as supplier_name FROM purchase_orders po JOIN suppliers s ON po.supplier_id=s.id WHERE $where ORDER BY po.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft','sent','partial','received','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="purchase_order.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Purchase Order</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Supplier</th><th>Date</th><th>Expected</th><th class="text-end">Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-cart"></i><p>No purchase orders found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="purchase_order.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= $row['expected_date'] ? format_date($row['expected_date']) : '-' ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="purchase_order.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="purchase_order.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <?= print_button(base_url('print/purchase_order.php?id=' . $row['id'])) ?>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this purchase order?"><i class="bi bi-trash"></i></button></form>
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

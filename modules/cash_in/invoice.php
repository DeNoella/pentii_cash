<?php
$page_title = 'Invoices';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/quick_add_client.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $client_id = (int)$_POST['client_id'];
        $date = $_POST['date'];
        $due_date = $_POST['due_date'];
        $tax_rate = (float)$_POST['tax_rate'];
        $discount = (float)($_POST['discount'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $items = $_POST['items'] ?? [];

        $subtotal = 0;
        foreach ($items as &$item) {
            $item['total'] = round((float)$item['qty'] * (float)$item['unit_price']);
            $subtotal += $item['total'];
        }
        $tax_amount = round($subtotal * $tax_rate / 100);
        $total = $subtotal + $tax_amount - $discount;

        try {
            $pdo->beginTransaction();
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, get_setting('invoice_prefix', 'PNT-INV'), 'invoices');
                $stmt = $pdo->prepare("INSERT INTO invoices (ref_number, client_id, created_by, date, due_date, subtotal, tax_rate, tax_amount, discount, total, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $client_id, $_SESSION['user_id'], $date, $due_date, $subtotal, $tax_rate, $tax_amount, $discount, $total, $status, $notes]);
                $inv_id = $pdo->lastInsertId();
            } else {
                $inv_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE invoices SET client_id=?, date=?, due_date=?, subtotal=?, tax_rate=?, tax_amount=?, discount=?, total=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$client_id, $date, $due_date, $subtotal, $tax_rate, $tax_amount, $discount, $total, $status, $notes, $inv_id]);
                $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id=?")->execute([$inv_id]);
            }

            $istmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit, unit_price, total) VALUES (?,?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['description'] ?? ''))) continue;
                $istmt->execute([$inv_id, $item['description'], (float)$item['qty'], $item['unit'] ?? 'piece', (float)$item['unit_price'], $item['total']]);
            }
            $pdo->commit();
            set_flash('success', 'Invoice ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: invoice.php?action=view&id=' . $inv_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM invoices WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Invoice deleted.');
        header('Location: invoice.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $pdo->prepare("UPDATE invoices SET status=? WHERE id=?")->execute([$_POST['new_status'], (int)$_POST['id']]);
        set_flash('success', 'Status updated.');
        header('Location: invoice.php?action=view&id=' . (int)$_POST['id']);
        exit;
    }
}

$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';

if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.address as client_address, c.tin_number as client_tin, c.phone as client_phone, c.email as client_email, u.name as created_by_name FROM invoices i JOIN clients c ON i.client_id=c.id JOIN users u ON i.created_by=u.id WHERE i.id=?");
    $stmt->execute([$id]);
    $inv = $stmt->fetch();
    if (!$inv) { echo '<div class="alert alert-danger">Invoice not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();

    // Calculate paid amount
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE invoice_id=?");
    $stmt->execute([$id]);
    $paid = (float)$stmt->fetchColumn();
    $balance = $inv['total'] - $paid;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="invoice.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/invoice.php?id=' . $inv['id'])) ?>
        <?php if (in_array($inv['status'], ['draft','sent'])): ?>
        <a href="invoice.php?action=edit&id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <?php if ($inv['status'] === 'draft'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="new_status" value="sent"><button class="btn btn-sm btn-info text-white"><i class="bi bi-send me-1"></i>Mark Sent</button></form>
        <?php endif; ?>
        <?php if ($balance > 0 && in_array($inv['status'], ['sent','partially_paid','overdue'])): ?>
        <a href="<?= base_url('modules/cash_in/receipt.php?action=create&invoice_id=' . $inv['id']) ?>" class="btn btn-sm btn-success"><i class="bi bi-cash me-1"></i>Record Payment</a>
        <?php endif; ?>
        <a href="<?= base_url('modules/cash_in/delivery_note.php?action=create&invoice_id=' . $inv['id']) ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-truck me-1"></i>Delivery Note</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($inv['ref_number']) ?></h5>
                <p class="mb-1"><strong>Client:</strong> <?= e($inv['client_name']) ?></p>
                <p class="mb-1"><strong>Address:</strong> <?= e($inv['client_address']) ?></p>
                <?php if ($inv['client_tin']): ?><p class="mb-1"><strong>TIN:</strong> <?= e($inv['client_tin']) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($inv['date']) ?></p>
                <p class="mb-1"><strong>Due Date:</strong> <?= format_date($inv['due_date']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($inv['status']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($inv['created_by_name']) ?></p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>#</th><th>Description</th><th>Qty</th><th>Unit</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td><td><?= e($item['description']) ?></td><td><?= e($item['qty']) ?></td>
                    <td><?= e($item['unit']) ?></td><td class="text-end"><?= format_rwf($item['unit_price']) ?></td><td class="text-end"><?= format_rwf($item['total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row">
            <div class="col-md-6">
                <?php if ($inv['notes']): ?><p><strong>Notes:</strong> <?= nl2br(e($inv['notes'])) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6">
                <table class="table table-sm" style="max-width:300px;margin-left:auto;">
                    <tr><td>Subtotal</td><td class="text-end"><?= format_rwf($inv['subtotal']) ?></td></tr>
                    <tr><td>VAT (<?= e($inv['tax_rate']) ?>%)</td><td class="text-end"><?= format_rwf($inv['tax_amount']) ?></td></tr>
                    <?php if ($inv['discount'] > 0): ?><tr><td>Discount</td><td class="text-end">-<?= format_rwf($inv['discount']) ?></td></tr><?php endif; ?>
                    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= format_rwf($inv['total']) ?></td></tr>
                    <tr class="text-success"><td>Paid</td><td class="text-end"><?= format_rwf($paid) ?></td></tr>
                    <tr class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><td>Balance</td><td class="text-end"><?= format_rwf($balance) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'):
    $inv = null; $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id=?"); $stmt->execute([$id]); $inv = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id=?"); $istmt->execute([$id]); $items = $istmt->fetchAll();
    }
    // Pre-fill from quotation conversion or invoice_id param
    $prefill_invoice = (int)($_GET['invoice_id'] ?? 0);
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Invoice</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($inv): ?><input type="hidden" name="id" value="<?= $inv['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Client</label>
                    <div class="input-group">
                        <select name="client_id" class="form-select" required>
                            <option value="">Select Client</option>
                            <?php foreach ($clients as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($inv && $inv['client_id'] == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#quickAddClientModal" title="Add new client"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($inv['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e($inv['due_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Discount (RWF)</label><input type="number" name="discount" id="discount" class="form-control" value="<?= e($inv['discount'] ?? 0) ?>" min="0"></div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['draft','sent'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($inv && $inv['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h6>Line Items</h6>
            <table class="table line-items-table" id="lineItems">
                <thead><tr><th style="width:35%">Description</th><th style="width:10%">Qty</th><th style="width:12%">Unit</th><th style="width:15%">Unit Price</th><th style="width:15%">Total</th><th style="width:5%"></th></tr></thead>
                <tbody>
                    <?php if (!empty($items)): foreach ($items as $i => $item): ?>
                    <tr>
                        <td><input type="text" name="items[<?= $i ?>][description]" class="form-control" value="<?= e($item['description']) ?>" required></td>
                        <td><input type="number" name="items[<?= $i ?>][qty]" class="form-control item-qty" value="<?= e($item['qty']) ?>" min="0.01" step="0.01" required></td>
                        <td><input type="text" name="items[<?= $i ?>][unit]" class="form-control" value="<?= e($item['unit']) ?>"></td>
                        <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control item-price" value="<?= e($item['unit_price']) ?>" min="0" required></td>
                        <td><input type="number" name="items[<?= $i ?>][total]" class="form-control item-total" value="<?= e($item['total']) ?>" readonly></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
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
                <div class="col-md-6"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= e($inv['notes'] ?? '') ?></textarea></div>
                <div class="col-md-6">
                    <div class="form-check mb-2"><input type="checkbox" class="form-check-input" id="vat_toggle" <?= (!$inv || $inv['tax_rate'] > 0) ? 'checked' : '' ?>><label class="form-check-label" for="vat_toggle">Apply 18% VAT</label></div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label small">Tax Rate %</label><input type="number" name="tax_rate" id="tax_rate" class="form-control" value="<?= e($inv['tax_rate'] ?? 18) ?>"></div>
                        <div class="col-6"><label class="form-label small">Tax Amount</label><input type="number" id="tax_amount" class="form-control" value="0" readonly></div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-6"><label class="form-label small">Subtotal</label><input type="number" id="subtotal" class="form-control" value="0" readonly></div>
                        <div class="col-6"><label class="form-label small fw-bold">Grand Total</label><input type="number" id="grand_total" class="form-control fw-bold" value="0" readonly></div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Invoice</button>
            <a href="invoice.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (i.ref_number LIKE ? OR c.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND i.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM invoices i JOIN clients c ON i.client_id=c.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT i.*, c.name as client_name FROM invoices i JOIN clients c ON i.client_id=c.id WHERE $where ORDER BY i.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Auto-update overdue
    $pdo->query("UPDATE invoices SET status='overdue' WHERE due_date < CURDATE() AND status IN ('sent','partially_paid')");
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft','sent','partially_paid','paid','overdue'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="invoice.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Client</th><th>Date</th><th>Due</th><th class="text-end">Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>No invoices found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr class="<?= $row['status'] === 'overdue' ? 'table-danger' : '' ?>">
                    <td><a href="invoice.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['client_name']) ?></td><td><?= format_date($row['date']) ?></td><td><?= format_date($row['due_date']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total']) ?></td><td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="invoice.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="invoice.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <?= print_button(base_url('print/invoice.php?id=' . $row['id'])) ?>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this invoice?"><i class="bi bi-trash"></i></button></form>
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

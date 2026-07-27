<?php
$page_title = 'Quotations';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/quick_add_client.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $client_id = (int)$_POST['client_id'];
        $date = $_POST['date'];
        $valid_until = $_POST['valid_until'];
        $tax_rate = (float)$_POST['tax_rate'];
        $notes = trim($_POST['notes'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $items = $_POST['items'] ?? [];

        $subtotal = 0;
        foreach ($items as &$item) {
            $item['total'] = round((float)$item['qty'] * (float)$item['unit_price']);
            $subtotal += $item['total'];
        }
        $tax_amount = round($subtotal * $tax_rate / 100);
        $total = $subtotal + $tax_amount;

        try {
            $pdo->beginTransaction();

            if ($post_action === 'create') {
                $ref = generate_ref($pdo, get_setting('quotation_prefix', 'PNT-QT'), 'quotations');
                $stmt = $pdo->prepare("INSERT INTO quotations (ref_number, client_id, created_by, date, valid_until, subtotal, tax_rate, tax_amount, total, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $client_id, $_SESSION['user_id'], $date, $valid_until, $subtotal, $tax_rate, $tax_amount, $total, $status, $notes]);
                $qid = $pdo->lastInsertId();
            } else {
                $qid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE quotations SET client_id=?, date=?, valid_until=?, subtotal=?, tax_rate=?, tax_amount=?, total=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$client_id, $date, $valid_until, $subtotal, $tax_rate, $tax_amount, $total, $status, $notes, $qid]);
                $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id=?")->execute([$qid]);
            }

            $istmt = $pdo->prepare("INSERT INTO quotation_items (quotation_id, description, qty, unit, unit_price, total) VALUES (?,?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['description'] ?? ''))) continue;
                $istmt->execute([$qid, $item['description'], (float)$item['qty'], $item['unit'] ?? 'piece', (float)$item['unit_price'], $item['total']]);
            }

            $pdo->commit();
            set_flash('success', 'Quotation ' . ($post_action === 'create' ? 'created' : 'updated') . ' successfully.');
            header('Location: quotation.php?action=view&id=' . $qid);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $did = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM quotations WHERE id=?")->execute([$did]);
        set_flash('success', 'Quotation deleted.');
        header('Location: quotation.php');
        exit;
    }

    if ($post_action === 'convert_to_invoice') {
        $qid = (int)$_POST['id'];
        $q = $pdo->prepare("SELECT * FROM quotations WHERE id=?")->execute([$qid]);
        $q = $pdo->prepare("SELECT * FROM quotations WHERE id=?");
        $q->execute([$qid]);
        $quot = $q->fetch();

        if ($quot && $quot['status'] !== 'converted') {
            try {
                $pdo->beginTransaction();
                $inv_ref = generate_ref($pdo, get_setting('invoice_prefix', 'PNT-INV'), 'invoices');
                $due_date = date('Y-m-d', strtotime($quot['date'] . ' +30 days'));

                $stmt = $pdo->prepare("INSERT INTO invoices (ref_number, quotation_id, client_id, created_by, date, due_date, subtotal, tax_rate, tax_amount, discount, total, status, notes) VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?)");
                $stmt->execute([$inv_ref, $qid, $quot['client_id'], $_SESSION['user_id'], date('Y-m-d'), $due_date, $quot['subtotal'], $quot['tax_rate'], $quot['tax_amount'], $quot['total'], 'draft', $quot['notes']]);
                $inv_id = $pdo->lastInsertId();

                $items = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id=?");
                $items->execute([$qid]);
                $istmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit, unit_price, total) VALUES (?,?,?,?,?,?)");
                while ($item = $items->fetch()) {
                    $istmt->execute([$inv_id, $item['description'], $item['qty'], $item['unit'], $item['unit_price'], $item['total']]);
                }

                $pdo->prepare("UPDATE quotations SET status='converted' WHERE id=?")->execute([$qid]);
                $pdo->commit();
                set_flash('success', 'Quotation converted to Invoice ' . $inv_ref);
                header('Location: invoice.php?action=view&id=' . $inv_id);
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash('danger', 'Error: ' . $e->getMessage());
            }
        }
    }

    if ($post_action === 'update_status') {
        $sid = (int)$_POST['id'];
        $new_status = $_POST['new_status'];
        $pdo->prepare("UPDATE quotations SET status=? WHERE id=?")->execute([$new_status, $sid]);
        set_flash('success', 'Status updated.');
        header('Location: quotation.php?action=view&id=' . $sid);
        exit;
    }
}

// Load clients for forms
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT id, name, default_price, unit FROM services ORDER BY name")->fetchAll();

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT q.*, c.name as client_name, c.address as client_address, c.tin_number as client_tin, c.phone as client_phone, c.email as client_email, u.name as created_by_name FROM quotations q JOIN clients c ON q.client_id=c.id JOIN users u ON q.created_by=u.id WHERE q.id=?");
    $stmt->execute([$id]);
    $q = $stmt->fetch();
    if (!$q) { echo '<div class="alert alert-danger">Quotation not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="quotation.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/quotation.php?id=' . $q['id'])) ?>
        <?php if ($q['status'] === 'draft'): ?>
        <a href="quotation.php?action=edit&id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" value="<?= $q['id'] ?>">
            <input type="hidden" name="new_status" value="sent">
            <button class="btn btn-sm btn-info text-white"><i class="bi bi-send me-1"></i>Mark Sent</button>
        </form>
        <?php endif; ?>
        <?php if ($q['status'] === 'sent'): ?>
        <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" value="<?= $q['id'] ?>">
            <input type="hidden" name="new_status" value="approved">
            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button>
        </form>
        <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" value="<?= $q['id'] ?>">
            <input type="hidden" name="new_status" value="rejected">
            <button class="btn btn-sm btn-danger"><i class="bi bi-x-lg me-1"></i>Reject</button>
        </form>
        <?php endif; ?>
        <?php if ($q['status'] === 'approved'): ?>
        <form method="POST" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="convert_to_invoice">
            <input type="hidden" name="id" value="<?= $q['id'] ?>">
            <button class="btn btn-sm btn-primary"><i class="bi bi-arrow-right-circle me-1"></i>Convert to Invoice</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($q['ref_number']) ?></h5>
                <p class="mb-1"><strong>Client:</strong> <?= e($q['client_name']) ?></p>
                <p class="mb-1"><strong>Address:</strong> <?= e($q['client_address']) ?></p>
                <?php if ($q['client_tin']): ?><p class="mb-1"><strong>TIN:</strong> <?= e($q['client_tin']) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($q['date']) ?></p>
                <p class="mb-1"><strong>Valid Until:</strong> <?= format_date($q['valid_until']) ?></p>
                <p class="mb-1"><strong>Status:</strong> <?= status_badge($q['status']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($q['created_by_name']) ?></p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>#</th><th>Description</th><th>Qty</th><th>Unit</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($item['description']) ?></td>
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
                <?php if ($q['notes']): ?>
                <p><strong>Notes:</strong> <?= nl2br(e($q['notes'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <table class="table table-sm" style="max-width: 300px; margin-left: auto;">
                    <tr><td>Subtotal</td><td class="text-end"><?= format_rwf($q['subtotal']) ?></td></tr>
                    <tr><td>VAT (<?= e($q['tax_rate']) ?>%)</td><td class="text-end"><?= format_rwf($q['tax_amount']) ?></td></tr>
                    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= format_rwf($q['total']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $q = null;
    $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM quotations WHERE id=?");
        $stmt->execute([$id]);
        $q = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id=?");
        $istmt->execute([$id]);
        $items = $istmt->fetchAll();
    }
?>
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Quotation</h6>
        <a href="quotation.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($q): ?><input type="hidden" name="id" value="<?= $q['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Client</label>
                    <div class="input-group">
                        <select name="client_id" class="form-select" required>
                            <option value="">Select Client</option>
                            <?php foreach ($clients as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($q && $q['client_id'] == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#quickAddClientModal" title="Add new client"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= e($q['date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Valid Until</label>
                    <input type="date" name="valid_until" class="form-control" value="<?= e($q['valid_until'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['draft','sent','approved'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($q && $q['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h6 class="mt-4 mb-2">Line Items</h6>
            <table class="table line-items-table" id="lineItems">
                <thead>
                    <tr>
                        <th style="width:35%">Description</th>
                        <th style="width:10%">Qty</th>
                        <th style="width:12%">Unit</th>
                        <th style="width:15%">Unit Price</th>
                        <th style="width:15%">Total</th>
                        <th style="width:5%"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $i => $item): ?>
                        <tr>
                            <td><input type="text" name="items[<?= $i ?>][description]" class="form-control" value="<?= e($item['description']) ?>" required></td>
                            <td><input type="number" name="items[<?= $i ?>][qty]" class="form-control item-qty" value="<?= e($item['qty']) ?>" min="0.01" step="0.01" required></td>
                            <td><input type="text" name="items[<?= $i ?>][unit]" class="form-control" value="<?= e($item['unit']) ?>"></td>
                            <td><input type="number" name="items[<?= $i ?>][unit_price]" class="form-control item-price" value="<?= e($item['unit_price']) ?>" min="0" step="1" required></td>
                            <td><input type="number" name="items[<?= $i ?>][total]" class="form-control item-total" value="<?= e($item['total']) ?>" readonly></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td><input type="text" name="items[0][description]" class="form-control" required></td>
                            <td><input type="number" name="items[0][qty]" class="form-control item-qty" value="1" min="0.01" step="0.01" required></td>
                            <td><input type="text" name="items[0][unit]" class="form-control" value="piece"></td>
                            <td><input type="number" name="items[0][unit_price]" class="form-control item-price" value="0" min="0" step="1" required></td>
                            <td><input type="number" name="items[0][total]" class="form-control item-total" value="0" readonly></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLineItem(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="addLineItem('lineItems')"><i class="bi bi-plus-lg me-1"></i>Add Line</button>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= e($q['notes'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <div class="mb-2">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="vat_toggle" <?= (!$q || $q['tax_rate'] > 0) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="vat_toggle">Apply 18% VAT</label>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label small">Tax Rate %</label><input type="number" name="tax_rate" id="tax_rate" class="form-control" value="<?= e($q['tax_rate'] ?? 18) ?>" step="0.01"></div>
                        <div class="col-6"><label class="form-label small">Tax Amount</label><input type="number" id="tax_amount" class="form-control" value="<?= e($q['tax_amount'] ?? 0) ?>" readonly></div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-6"><label class="form-label small">Subtotal</label><input type="number" id="subtotal" class="form-control" value="<?= e($q['subtotal'] ?? 0) ?>" readonly></div>
                        <div class="col-6"><label class="form-label small fw-bold">Grand Total</label><input type="number" id="grand_total" class="form-control fw-bold" value="<?= e($q['total'] ?? 0) ?>" readonly></div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Quotation</button>
                <a href="quotation.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status'] ?? '';

    $where = "1=1";
    $params = [];
    if ($search) { $where .= " AND (q.ref_number LIKE ? OR c.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($status_filter) { $where .= " AND q.status = ?"; $params[] = $status_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM quotations q JOIN clients c ON q.client_id=c.id WHERE $where", $params);

    $stmt = $pdo->prepare("SELECT q.*, c.name as client_name FROM quotations q JOIN clients c ON q.client_id=c.id WHERE $where ORDER BY q.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft','sent','approved','rejected','converted'] as $s): ?>
            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="quotation.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Quotation</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr><th>Ref#</th><th>Client</th><th>Date</th><th>Valid Until</th><th class="text-end">Total</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>No quotations found</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a href="quotation.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['client_name']) ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= format_date($row['valid_until']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="quotation.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="quotation.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <?= print_button(base_url('print/quotation.php?id=' . $row['id'])) ?>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this quotation?"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer bg-white"><?= pagination_links($pagination) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

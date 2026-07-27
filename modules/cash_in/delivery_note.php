<?php
$page_title = 'Delivery Notes';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $invoice_id = (int)($_POST['invoice_id'] ?? 0) ?: null;
        $client_id = (int)$_POST['client_id'];
        $date = $_POST['date'];
        $delivered_by = trim($_POST['delivered_by'] ?? '');
        $received_by = trim($_POST['received_by'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        try {
            $pdo->beginTransaction();
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, get_setting('dn_prefix', 'PNT-DN'), 'delivery_notes');
                $stmt = $pdo->prepare("INSERT INTO delivery_notes (ref_number, invoice_id, client_id, created_by, date, delivered_by, received_by, status, notes) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $invoice_id, $client_id, $_SESSION['user_id'], $date, $delivered_by, $received_by, $status, $notes]);
                $dn_id = $pdo->lastInsertId();
            } else {
                $dn_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE delivery_notes SET invoice_id=?, client_id=?, date=?, delivered_by=?, received_by=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$invoice_id, $client_id, $date, $delivered_by, $received_by, $status, $notes, $dn_id]);
                $pdo->prepare("DELETE FROM delivery_note_items WHERE delivery_note_id=?")->execute([$dn_id]);
            }

            $istmt = $pdo->prepare("INSERT INTO delivery_note_items (delivery_note_id, description, qty, unit, notes) VALUES (?,?,?,?,?)");
            foreach ($items as $item) {
                if (empty(trim($item['description'] ?? ''))) continue;
                $istmt->execute([$dn_id, $item['description'], (float)$item['qty'], $item['unit'] ?? 'piece', $item['notes'] ?? '']);
            }
            $pdo->commit();
            set_flash('success', 'Delivery note saved.');
            header('Location: delivery_note.php?action=view&id=' . $dn_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM delivery_notes WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Delivery note deleted.');
        header('Location: delivery_note.php');
        exit;
    }

    if ($post_action === 'update_status') {
        $pdo->prepare("UPDATE delivery_notes SET status=? WHERE id=?")->execute([$_POST['new_status'], (int)$_POST['id']]);
        set_flash('success', 'Status updated.');
        header('Location: delivery_note.php?action=view&id=' . (int)$_POST['id']);
        exit;
    }
}

$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';

if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT d.*, c.name as client_name, c.address as client_address, u.name as created_by_name, i.ref_number as invoice_ref FROM delivery_notes d JOIN clients c ON d.client_id=c.id JOIN users u ON d.created_by=u.id LEFT JOIN invoices i ON d.invoice_id=i.id WHERE d.id=?");
    $stmt->execute([$id]);
    $dn = $stmt->fetch();
    if (!$dn) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $items = $pdo->prepare("SELECT * FROM delivery_note_items WHERE delivery_note_id=?");
    $items->execute([$id]);
    $items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="delivery_note.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/delivery_note.php?id=' . $dn['id'])) ?>
        <?php if ($dn['status'] === 'pending'): ?>
        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?= $dn['id'] ?>"><input type="hidden" name="new_status" value="delivered"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Mark Delivered</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h5><?= e($dn['ref_number']) ?></h5>
                <p class="mb-1"><strong>Client:</strong> <?= e($dn['client_name']) ?></p>
                <p class="mb-1"><strong>Address:</strong> <?= e($dn['client_address']) ?></p>
                <?php if ($dn['invoice_ref']): ?><p class="mb-1"><strong>Invoice:</strong> <?= e($dn['invoice_ref']) ?></p><?php endif; ?>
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

<?php elseif ($action === 'create' || $action === 'edit'):
    $dn = null; $items = [];
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM delivery_notes WHERE id=?"); $stmt->execute([$id]); $dn = $stmt->fetch();
        $istmt = $pdo->prepare("SELECT * FROM delivery_note_items WHERE delivery_note_id=?"); $istmt->execute([$id]); $items = $istmt->fetchAll();
    }
    // Pre-fill from invoice
    $inv_id = (int)($_GET['invoice_id'] ?? ($dn['invoice_id'] ?? 0));
    $inv_items = [];
    if ($inv_id && empty($items)) {
        $inv = $pdo->prepare("SELECT * FROM invoices WHERE id=?"); $inv->execute([$inv_id]); $inv_data = $inv->fetch();
        if ($inv_data) {
            $inv_items_stmt = $pdo->prepare("SELECT description, qty, unit FROM invoice_items WHERE invoice_id=?");
            $inv_items_stmt->execute([$inv_id]);
            $inv_items = $inv_items_stmt->fetchAll();
        }
    }
    $use_items = !empty($items) ? $items : $inv_items;
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Delivery Note</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($dn): ?><input type="hidden" name="id" value="<?= $dn['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Client</label>
                    <select name="client_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (($dn && $dn['client_id'] == $c['id']) || (isset($inv_data) && $inv_data['client_id'] == $c['id'])) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Invoice ID</label><input type="number" name="invoice_id" class="form-control" value="<?= $inv_id ?>"></div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($dn['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Delivered By</label><input type="text" name="delivered_by" class="form-control" value="<?= e($dn['delivered_by'] ?? '') ?>"></div>
                <div class="col-md-2"><label class="form-label">Received By</label><input type="text" name="received_by" class="form-control" value="<?= e($dn['received_by'] ?? '') ?>"></div>
                <div class="col-md-1"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['pending','delivered','returned'] as $s): ?>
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

            <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($dn['notes'] ?? '') ?></textarea></div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
            <a href="delivery_note.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $search = trim($_GET['search'] ?? '');
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (d.ref_number LIKE ? OR c.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM delivery_notes d JOIN clients c ON d.client_id=c.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT d.*, c.name as client_name FROM delivery_notes d JOIN clients c ON d.client_id=c.id WHERE $where ORDER BY d.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
    </form>
    <a href="delivery_note.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Delivery Note</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Client</th><th>Date</th><th>Delivered By</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-truck"></i><p>No delivery notes</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="delivery_note.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['client_name']) ?></td><td><?= format_date($row['date']) ?></td>
                    <td><?= e($row['delivered_by']) ?></td><td><?= status_badge($row['status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="delivery_note.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <?= print_button(base_url('print/delivery_note.php?id=' . $row['id'])) ?>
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

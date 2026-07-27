<?php
$page_title = 'Receipts';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/quick_add_client.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $invoice_id = (int)($_POST['invoice_id'] ?? 0) ?: null;
        $client_id = (int)$_POST['client_id'];
        $date = $_POST['date'];
        $amount = (float)$_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $reference_number = trim($_POST['reference_number'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, get_setting('receipt_prefix', 'PNT-RCT'), 'receipts');
                $stmt = $pdo->prepare("INSERT INTO receipts (ref_number, invoice_id, client_id, created_by, date, amount, payment_method, reference_number, notes) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $invoice_id, $client_id, $_SESSION['user_id'], $date, $amount, $payment_method, $reference_number, $notes]);
                $rcpt_id = $pdo->lastInsertId();

                // Update invoice payment status
                if ($invoice_id) {
                    $stmt = $pdo->prepare("SELECT total FROM invoices WHERE id=?");
                    $stmt->execute([$invoice_id]);
                    $inv_total = (float)$stmt->fetchColumn();

                    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE invoice_id=?");
                    $stmt->execute([$invoice_id]);
                    $total_paid = (float)$stmt->fetchColumn();

                    $new_status = $total_paid >= $inv_total ? 'paid' : 'partially_paid';
                    $pdo->prepare("UPDATE invoices SET status=? WHERE id=?")->execute([$new_status, $invoice_id]);
                }

                // Create proof of payment
                $pop_ref = generate_ref($pdo, 'PNT-POP', 'proofs_of_payment');
                $pdo->prepare("INSERT INTO proofs_of_payment (ref_number, type, related_id, related_type, date, amount, payment_method, reference, paid_by, paid_to, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$pop_ref, 'incoming', $rcpt_id, 'receipt', $date, $amount, $payment_method, $reference_number, '', get_setting('company_name'), $notes]);

            } else {
                $rcpt_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE receipts SET invoice_id=?, client_id=?, date=?, amount=?, payment_method=?, reference_number=?, notes=? WHERE id=?");
                $stmt->execute([$invoice_id, $client_id, $date, $amount, $payment_method, $reference_number, $notes, $rcpt_id]);
            }
            set_flash('success', 'Receipt saved.');
            header('Location: receipt.php?action=view&id=' . $rcpt_id);
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM receipts WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Receipt deleted.');
        header('Location: receipt.php');
        exit;
    }
}

$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';

if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT r.*, c.name as client_name, c.address as client_address, u.name as created_by_name, i.ref_number as invoice_ref FROM receipts r JOIN clients c ON r.client_id=c.id JOIN users u ON r.created_by=u.id LEFT JOIN invoices i ON r.invoice_id=i.id WHERE r.id=?");
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="receipt.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <?= print_button(base_url('print/receipt.php?id=' . $r['id'])) ?>
</div>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><?= e($r['ref_number']) ?></h5>
                <p class="mb-1"><strong>Client:</strong> <?= e($r['client_name']) ?></p>
                <?php if ($r['invoice_ref']): ?><p class="mb-1"><strong>Invoice:</strong> <?= e($r['invoice_ref']) ?></p><?php endif; ?>
                <p class="mb-1"><strong>Payment Method:</strong> <?= e(ucwords(str_replace('_',' ',$r['payment_method']))) ?></p>
                <?php if ($r['reference_number']): ?><p class="mb-1"><strong>Reference:</strong> <?= e($r['reference_number']) ?></p><?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-1"><strong>Date:</strong> <?= format_date($r['date']) ?></p>
                <p class="mb-1"><strong>Created By:</strong> <?= e($r['created_by_name']) ?></p>
                <h3 class="text-success mt-3"><?= format_rwf($r['amount']) ?></h3>
                <p class="text-muted small"><?= rwf_in_words($r['amount']) ?></p>
            </div>
        </div>
        <?php if ($r['notes']): ?><hr><p><strong>Notes:</strong> <?= nl2br(e($r['notes'])) ?></p><?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'):
    $r = null;
    if ($action === 'edit' && $id) { $stmt = $pdo->prepare("SELECT * FROM receipts WHERE id=?"); $stmt->execute([$id]); $r = $stmt->fetch(); }

    // Pre-fill from invoice
    $inv_id = (int)($_GET['invoice_id'] ?? ($r['invoice_id'] ?? 0));
    $inv_balance = 0;
    $prefill_client = 0;
    if ($inv_id) {
        $inv = $pdo->prepare("SELECT i.*, COALESCE(SUM(rc.amount),0) as paid FROM invoices i LEFT JOIN receipts rc ON rc.invoice_id=i.id WHERE i.id=? GROUP BY i.id");
        $inv->execute([$inv_id]);
        $inv_data = $inv->fetch();
        if ($inv_data) {
            $inv_balance = $inv_data['total'] - $inv_data['paid'];
            $prefill_client = $inv_data['client_id'];
        }
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Receipt</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($r): ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Client</label>
                    <div class="input-group">
                        <select name="client_id" class="form-select" required>
                            <option value="">Select</option>
                            <?php foreach ($clients as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (($r && $r['client_id'] == $c['id']) || $prefill_client == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#quickAddClientModal" title="Add new client"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </div>
                <div class="col-md-2"><label class="form-label">Invoice ID</label><input type="number" name="invoice_id" class="form-control" value="<?= $inv_id ?>"></div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($r['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2">
                    <label class="form-label">Amount (RWF) <?php if ($inv_balance > 0): ?><small class="text-muted">Balance: <?= format_rwf($inv_balance) ?></small><?php endif; ?></label>
                    <input type="number" name="amount" class="form-control" value="<?= e($r['amount'] ?? $inv_balance) ?>" min="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                        <?php foreach (['cash'=>'Cash','bank_transfer'=>'Bank Transfer','mtn_momo'=>'MTN MoMo','airtel_money'=>'Airtel Money','cheque'=>'Cheque'] as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= ($r && $r['payment_method'] === $k) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="form-label">Reference Number</label><input type="text" name="reference_number" class="form-control" value="<?= e($r['reference_number'] ?? '') ?>" placeholder="Transaction/Cheque reference"></div>
                <div class="col-md-8"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control" value="<?= e($r['notes'] ?? '') ?>"></div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Receipt</button>
            <a href="receipt.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else:
    $search = trim($_GET['search'] ?? '');
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (r.ref_number LIKE ? OR c.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT r.*, c.name as client_name FROM receipts r JOIN clients c ON r.client_id=c.id WHERE $where ORDER BY r.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
    </form>
    <a href="receipt.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Receipt</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>Client</th><th>Date</th><th>Method</th><th class="text-end">Amount</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><p>No receipts</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="receipt.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['client_name']) ?></td><td><?= format_date($row['date']) ?></td>
                    <td><?= e(ucwords(str_replace('_',' ',$row['payment_method']))) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="receipt.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <?= print_button(base_url('print/receipt.php?id=' . $row['id'])) ?>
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

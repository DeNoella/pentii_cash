<?php
$page_title = 'Suppliers';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('suppliers');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $name = trim($_POST['name']);
        $contact_person = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $tin_number = trim($_POST['tin_number'] ?? '');
        $payment_terms = trim($_POST['payment_terms'] ?? '');
        $bank_name = trim($_POST['bank_name'] ?? '');
        $bank_account = trim($_POST['bank_account'] ?? '');

        try {
            if ($post_action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address, tin_number, payment_terms, bank_name, bank_account) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$name, $contact_person, $phone, $email, $address, $tin_number, $payment_terms, $bank_name, $bank_account]);
                $sid = $pdo->lastInsertId();
                set_flash('success', 'Supplier created.');
                header('Location: suppliers.php?action=view&id=' . $sid);
                exit;
            } else {
                $sid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=?, tin_number=?, payment_terms=?, bank_name=?, bank_account=? WHERE id=?");
                $stmt->execute([$name, $contact_person, $phone, $email, $address, $tin_number, $payment_terms, $bank_name, $bank_account, $sid]);
                set_flash('success', 'Supplier updated.');
                header('Location: suppliers.php?action=view&id=' . $sid);
                exit;
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM suppliers WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Supplier deleted.');
        header('Location: suppliers.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id=?");
    $stmt->execute([$id]);
    $s = $stmt->fetch();
    if (!$s) { echo '<div class="alert alert-danger">Supplier not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="suppliers.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <a href="suppliers.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><?= e($s['name']) ?></h5>
                <?php if ($s['contact_person']): ?><p class="mb-1"><strong>Contact Person:</strong> <?= e($s['contact_person']) ?></p><?php endif; ?>
                <?php if ($s['phone']): ?><p class="mb-1"><strong>Phone:</strong> <?= e($s['phone']) ?></p><?php endif; ?>
                <?php if ($s['email']): ?><p class="mb-1"><strong>Email:</strong> <?= e($s['email']) ?></p><?php endif; ?>
                <?php if ($s['address']): ?><p class="mb-1"><strong>Address:</strong> <?= e($s['address']) ?></p><?php endif; ?>
                            </div>
            <div class="col-md-6">
                <?php if ($s['tin_number']): ?><p class="mb-1"><strong>TIN:</strong> <?= e($s['tin_number']) ?></p><?php endif; ?>
                <?php if ($s['payment_terms']): ?><p class="mb-1"><strong>Payment Terms:</strong> <?= e($s['payment_terms']) ?></p><?php endif; ?>
                <?php if ($s['bank_name']): ?><p class="mb-1"><strong>Bank:</strong> <?= e($s['bank_name']) ?></p><?php endif; ?>
                <?php if ($s['bank_account']): ?><p class="mb-1"><strong>Account:</strong> <?= e($s['bank_account']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $s = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id=?");
        $stmt->execute([$id]);
        $s = $stmt->fetch();
    }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Supplier</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($s): ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Company Name</label>
                    <input type="text" name="name" class="form-control" value="<?= e($s['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= e($s['contact_person'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($s['phone'] ?? '') ?>">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($s['email'] ?? '') ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= e($s['address'] ?? '') ?>">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">TIN Number</label>
                    <input type="text" name="tin_number" class="form-control" value="<?= e($s['tin_number'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Payment Terms</label>
                    <select name="payment_terms" class="form-select">
                        <option value="">Select</option>
                        <?php foreach (['Net 15','Net 30','Net 60','Due on Receipt','50% Advance','COD'] as $pt): ?>
                        <option value="<?= $pt ?>" <?= (($s['payment_terms'] ?? '') === $pt) ? 'selected' : '' ?>><?= $pt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="<?= e($s['bank_name'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bank Account</label>
                    <input type="text" name="bank_account" class="form-control" value="<?= e($s['bank_account'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Supplier</button>
            <a href="suppliers.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ? OR s.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM suppliers s WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT s.* FROM suppliers s WHERE $where ORDER BY s.name LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search suppliers..." value="<?= e($search) ?>">
    </form>
    <a href="suppliers.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Supplier</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Payment Terms</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-truck"></i><p>No suppliers found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><a href="suppliers.php?action=view&id=<?= $row['id'] ?>"><?= e($row['name']) ?></a></td>
                    <td><?= e($row['contact_person'] ?? '') ?></td>
                    <td><?= e($row['phone'] ?? '') ?></td>
                    <td><?= e($row['email'] ?? '') ?></td>
                    <td><?= e($row['payment_terms'] ?? '') ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="suppliers.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="suppliers.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this supplier?"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer bg-white"><?= pagination_links($pagination) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

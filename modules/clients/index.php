<?php
$page_title = 'Clients';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $tin_number = trim($_POST['tin_number'] ?? '');

        if (empty($name)) {
            set_flash('danger', 'Client name is required.');
            header('Location: index.php?action=' . ($post_action === 'update' ? 'edit&id=' . (int)$_POST['id'] : 'create'));
            exit;
        }

        try {
            if ($post_action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO clients (name, contact_person, phone, email, address, tin_number) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$name, $contact_person, $phone, $email, $address, $tin_number]);
                $new_id = $pdo->lastInsertId();
                set_flash('success', 'Client created successfully.');
                header('Location: index.php?action=view&id=' . $new_id);
                exit;
            } else {
                $cid = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE clients SET name=?, contact_person=?, phone=?, email=?, address=?, tin_number=? WHERE id=?");
                $stmt->execute([$name, $contact_person, $phone, $email, $address, $tin_number, $cid]);
                set_flash('success', 'Client updated successfully.');
                header('Location: index.php?action=view&id=' . $cid);
                exit;
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $cid = (int)$_POST['id'];
        // Check for linked records before deleting
        $linked = (int)$pdo->prepare("SELECT COUNT(*) FROM quotations WHERE client_id=?")->execute([$cid]);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE client_id=?");
        $stmt->execute([$cid]);
        $qt_count = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE client_id=?");
        $stmt->execute([$cid]);
        $inv_count = (int)$stmt->fetchColumn();

        if ($qt_count > 0 || $inv_count > 0) {
            set_flash('danger', 'Cannot delete client — they have ' . $qt_count . ' quotation(s) and ' . $inv_count . ' invoice(s) linked.');
        } else {
            $pdo->prepare("DELETE FROM clients WHERE id=?")->execute([$cid]);
            set_flash('success', 'Client deleted.');
        }
        header('Location: index.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id=?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();
    if (!$client) { echo '<div class="alert alert-danger">Client not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    // Revenue stats
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM receipts WHERE client_id=?");
    $stmt->execute([$id]);
    $total_revenue = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM quotations WHERE client_id=?");
    $stmt->execute([$id]);
    $qt_count = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE client_id=?");
    $stmt->execute([$id]);
    $inv_count = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM invoices WHERE client_id=? AND status IN ('sent','partially_paid','overdue')");
    $stmt->execute([$id]);
    $outstanding = (float)$stmt->fetchColumn();

    // Recent invoices
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE client_id=? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$id]);
    $recent_invoices = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <a href="index.php?action=edit&id=<?= $client['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="<?= base_url('modules/cash_in/quotation.php?action=create&client_id=' . $client['id']) ?>" class="btn btn-sm btn-success"><i class="bi bi-plus-lg me-1"></i>New Quotation</a>
        <a href="<?= base_url('modules/cash_in/invoice.php?action=create&client_id=' . $client['id']) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cash-stack"></i></div>
                <div><div class="kpi-value"><?= format_rwf($total_revenue) ?></div><div class="kpi-label">Total Revenue</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-exclamation-circle"></i></div>
                <div><div class="kpi-value"><?= format_rwf($outstanding) ?></div><div class="kpi-label">Outstanding</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-file-text"></i></div>
                <div><div class="kpi-value"><?= $qt_count ?></div><div class="kpi-label">Quotations</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-receipt"></i></div>
                <div><div class="kpi-value"><?= $inv_count ?></div><div class="kpi-label">Invoices</div></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Client Details -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-person me-2"></i>Client Details</h6></div>
            <div class="card-body">
                <h5 class="mb-3"><?= e($client['name']) ?></h5>
                <table class="table table-sm table-borderless">
                    <?php if ($client['contact_person']): ?><tr><td class="text-muted" style="width:40%">Contact Person</td><td class="fw-bold"><?= e($client['contact_person']) ?></td></tr><?php endif; ?>
                    <?php if ($client['phone']): ?><tr><td class="text-muted">Phone</td><td><?= e($client['phone']) ?></td></tr><?php endif; ?>
                    <?php if ($client['email']): ?><tr><td class="text-muted">Email</td><td><?= e($client['email']) ?></td></tr><?php endif; ?>
                    <?php if ($client['address']): ?><tr><td class="text-muted">Address</td><td><?= e($client['address']) ?></td></tr><?php endif; ?>
                    <?php if ($client['tin_number']): ?><tr><td class="text-muted">TIN Number</td><td><code><?= e($client['tin_number']) ?></code></td></tr><?php endif; ?>
                    <tr><td class="text-muted">Added</td><td><?= format_date($client['created_at']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Invoices -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Recent Invoices</h6></div>
            <div class="card-body p-0">
                <?php if (empty($recent_invoices)): ?>
                <div class="empty-state py-4"><i class="bi bi-inbox"></i><p>No invoices yet</p></div>
                <?php else: ?>
                <table class="table table-hover table-sm mb-0">
                    <thead><tr><th>Ref</th><th>Date</th><th>Due</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($recent_invoices as $inv): ?>
                        <tr>
                            <td><a href="<?= base_url('modules/cash_in/invoice.php?action=view&id=' . $inv['id']) ?>"><?= e($inv['ref_number']) ?></a></td>
                            <td><?= format_date($inv['date']) ?></td>
                            <td><?= format_date($inv['due_date']) ?></td>
                            <td class="text-end fw-bold"><?= format_rwf($inv['total']) ?></td>
                            <td><?= status_badge($inv['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $client = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id=?");
        $stmt->execute([$id]);
        $client = $stmt->fetch();
        if (!$client) { echo '<div class="alert alert-danger">Client not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }
    }

?>
<div class="card" style="max-width: 800px;">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0"><?= $action === 'edit' ? 'Edit Client' : 'New Client' ?></h6>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($client): ?><input type="hidden" name="id" value="<?= $client['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label">Company / Client Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= e($client['name'] ?? '') ?>" required autofocus>
                </div>
                <div class="col-md-4">
                    <label class="form-label">TIN Number</label>
                    <input type="text" name="tin_number" class="form-control" value="<?= e($client['tin_number'] ?? '') ?>" placeholder="e.g. 100234567">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" value="<?= e($client['contact_person'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" class="form-control" value="<?= e($client['phone'] ?? '') ?>" placeholder="+250 7XX XXX XXX">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($client['email'] ?? '') ?>">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= e($client['address'] ?? '') ?>" placeholder="e.g. KG 11 Ave, Kimihurura, Kigali">
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?= $action === 'edit' ? 'Save Changes' : 'Create Client' ?></button>
                <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $where = "1=1";
    $params = [];
    if ($search) { $where .= " AND (c.name LIKE ? OR c.contact_person LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.tin_number LIKE ?)"; $params = array_fill(0, 5, "%$search%"); }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM clients c WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT c.*, (SELECT COALESCE(SUM(r.amount),0) FROM receipts r WHERE r.client_id=c.id) as total_revenue, (SELECT COUNT(*) FROM invoices i WHERE i.client_id=c.id) as invoice_count FROM clients c WHERE $where ORDER BY c.name ASC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search clients..." value="<?= e($search) ?>">
    </form>
    <a href="index.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Client</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr><th>Name</th><th>Contact</th><th>Phone</th><th>TIN</th><th class="text-end">Revenue</th><th class="text-center">Invoices</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-people"></i><p>No clients found</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a href="index.php?action=view&id=<?= $row['id'] ?>" class="fw-bold text-decoration-none"><?= e($row['name']) ?></a></td>
                    <td><?= e($row['contact_person']) ?></td>
                    <td><?= e($row['phone']) ?></td>
                    <td><code><?= e($row['tin_number']) ?></code></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['total_revenue']) ?></td>
                    <td class="text-center"><?= (int)$row['invoice_count'] ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="index.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="index.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this client? This cannot be undone."><i class="bi bi-trash"></i></button>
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

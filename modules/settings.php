<?php
$page_title = 'System Settings';
require_once __DIR__ . '/../includes/auth.php';
require_login();

// Admin only
if (current_user()['role'] !== 'admin') {
    http_response_code(403);
    include __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-danger"><h4><i class="bi bi-shield-exclamation me-2"></i>Access Denied</h4><p>Only administrators can access settings.</p></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = (int)($_GET['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    // Save system settings
    if ($post_action === 'save_settings') {
        $keys = [
            'company_name', 'company_address', 'company_phone', 'company_email',
            'company_tin', 'currency', 'tax_rate', 'invoice_prefix', 'quotation_prefix',
            'po_prefix', 'receipt_prefix', 'dn_prefix', 'footer_text'
        ];
        $stmt = $pdo->prepare("INSERT INTO system_settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                $stmt->execute([$key, trim($_POST[$key])]);
                $settings[$key] = trim($_POST[$key]);
            }
        }
        set_flash('success', 'Settings updated successfully.');
        header('Location: settings.php');
        exit;
    }

    // Toggle user status (activate/deactivate)
    if ($post_action === 'toggle_user') {
        $uid = (int)$_POST['user_id'];
        if ($uid !== (int)$_SESSION['user_id']) {
            $pdo->prepare("UPDATE users SET status = IF(status=1, 0, 1) WHERE id=?")->execute([$uid]);
            set_flash('success', 'User status updated.');
        } else {
            set_flash('danger', 'You cannot deactivate your own account.');
        }
        header('Location: settings.php');
        exit;
    }

    // Create new user
    if ($post_action === 'create_user') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $password = $_POST['password'];

        if ($name && $email && $password && strlen($password) >= 6) {
            $exists = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email=?");
            $exists->execute([$email]);
            if ((int)$exists->fetchColumn() > 0) {
                set_flash('danger', 'A user with this email already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?,?,?,?,1)")
                    ->execute([$name, $email, $hash, $role]);
                set_flash('success', 'User created successfully.');
            }
        } else {
            set_flash('danger', 'Please fill all fields. Password must be at least 6 characters.');
        }
        header('Location: settings.php');
        exit;
    }

    // Update user
    if ($post_action === 'update_user') {
        $uid = (int)$_POST['user_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $new_password = trim($_POST['new_password'] ?? '');

        if ($name && $email) {
            $pdo->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?")->execute([$name, $email, $role, $uid]);

            if ($new_password && strlen($new_password) >= 6) {
                $hash = password_hash($new_password, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $uid]);
            }

            set_flash('success', 'User updated successfully.');
        } else {
            set_flash('danger', 'Name and email are required.');
        }
        header('Location: settings.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';

// ===== EDIT USER VIEW =====
if ($action === 'edit_user' && $user_id):
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$user_id]);
    $edit_user = $stmt->fetch();
    if (!$edit_user) { echo '<div class="alert alert-danger">User not found.</div>'; include __DIR__ . '/../includes/footer.php'; exit; }
?>
<div class="card" style="max-width: 600px;">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit User: <?= e($edit_user['name']) ?></h6>
        <a href="settings.php" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?>">

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($edit_user['name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($edit_user['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <?php foreach (['admin','finance','operations','legal','procurement','design','media'] as $r): ?>
                    <option value="<?= $r ?>" <?= $edit_user['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters" minlength="6">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
            <a href="settings.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php else: ?>

<!-- System Settings -->
<div class="card">
    <div class="card-header bg-white">
        <h6 class="mb-0"><i class="bi bi-gear me-2"></i>System Settings</h6>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_settings">

            <h6 class="text-muted mb-3">Company Information</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Company Name</label>
                    <input type="text" name="company_name" class="form-control" value="<?= e(get_setting('company_name', 'Pentti Design & Print Ltd')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Company Address</label>
                    <input type="text" name="company_address" class="form-control" value="<?= e(get_setting('company_address')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone</label>
                    <input type="text" name="company_phone" class="form-control" value="<?= e(get_setting('company_phone')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="company_email" class="form-control" value="<?= e(get_setting('company_email')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">TIN Number</label>
                    <input type="text" name="company_tin" class="form-control" value="<?= e(get_setting('company_tin')) ?>">
                </div>
            </div>

            <h6 class="text-muted mb-3">Financial Settings</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label">Currency</label>
                    <input type="text" name="currency" class="form-control" value="<?= e(get_setting('currency', 'RWF')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tax Rate (%)</label>
                    <input type="number" name="tax_rate" class="form-control" value="<?= e(get_setting('tax_rate', '18')) ?>" step="0.01">
                </div>
            </div>

            <h6 class="text-muted mb-3">Document Prefixes</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <label class="form-label">Quotation</label>
                    <input type="text" name="quotation_prefix" class="form-control" value="<?= e(get_setting('quotation_prefix', 'PNT-QT')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Invoice</label>
                    <input type="text" name="invoice_prefix" class="form-control" value="<?= e(get_setting('invoice_prefix', 'PNT-INV')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">PO</label>
                    <input type="text" name="po_prefix" class="form-control" value="<?= e(get_setting('po_prefix', 'PNT-PO')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Receipt</label>
                    <input type="text" name="receipt_prefix" class="form-control" value="<?= e(get_setting('receipt_prefix', 'PNT-RCT')) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Delivery Note</label>
                    <input type="text" name="dn_prefix" class="form-control" value="<?= e(get_setting('dn_prefix', 'PNT-DN')) ?>">
                </div>
            </div>

            <h6 class="text-muted mb-3">Document Footer</h6>
            <div class="mb-4">
                <textarea name="footer_text" class="form-control" rows="2"><?= e(get_setting('footer_text', 'Thank you for your business. Payment terms: 30 days net.')) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Settings</button>
        </form>
    </div>
</div>

<!-- User Management -->
<div class="card mt-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-people me-2"></i>User Management</h6>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-plus-lg me-1"></i>Add User</button>
    </div>
    <div class="card-body p-0">
        <?php $users = $pdo->query("SELECT * FROM users ORDER BY name")->fetchAll(); ?>
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr class="<?= !$u['status'] ? 'table-secondary' : '' ?>">
                    <td class="fw-bold"><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><?= $u['status'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' ?></td>
                    <td class="small text-muted"><?= format_date($u['created_at']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="settings.php?action=edit_user&user_id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Edit"><i class="bi bi-pencil"></i></a>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_user">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <?php if ($u['status']): ?>
                                <button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Deactivate this user?" title="Deactivate"><i class="bi bi-person-x"></i></button>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-success btn-action" title="Activate"><i class="bi bi-person-check"></i></button>
                                <?php endif; ?>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_user">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <?php foreach (['admin','finance','operations','legal','procurement','design','media'] as $r): ?>
                            <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

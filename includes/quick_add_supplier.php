<?php
/**
 * Quick Add Supplier Modal
 * Include this in any page that has a supplier_id dropdown.
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_add_supplier' && verify_csrf()) {
    $name = trim($_POST['quick_supplier_name'] ?? '');
    $phone = trim($_POST['quick_supplier_phone'] ?? '');
    $email = trim($_POST['quick_supplier_email'] ?? '');
    $payment_terms = trim($_POST['quick_supplier_terms'] ?? '');

    if ($name) {
        try {
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, phone, email, payment_terms) VALUES (?,?,?,?)");
            $stmt->execute([$name, $phone, $email, $payment_terms]);
            $new_id = $pdo->lastInsertId();

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'id' => $new_id, 'name' => $name]);
                exit;
            }

            set_flash('success', 'Supplier "' . $name . '" created.');
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        } catch (Exception $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit;
            }
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }
}
?>

<!-- Quick Add Supplier Modal -->
<div class="modal fade" id="quickAddSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form id="quickAddSupplierForm" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="quick_add_supplier">
                <div class="modal-header py-2">
                    <h6 class="modal-title"><i class="bi bi-truck me-1"></i>Quick Add Supplier</h6>
                    <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="quick_supplier_name" class="form-control form-control-sm" required placeholder="e.g. PaperWorks Rwanda">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Phone</label>
                        <input type="tel" name="quick_supplier_phone" class="form-control form-control-sm" placeholder="+250 7XX XXX XXX">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Email</label>
                        <input type="email" name="quick_supplier_email" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Payment Terms</label>
                        <input type="text" name="quick_supplier_terms" class="form-control form-control-sm" placeholder="e.g. Net 30">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Add Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('quickAddSupplierForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    var formData = new FormData(form);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', window.location.href, true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                var resp = JSON.parse(xhr.responseText);
                if (resp.success) {
                    document.querySelectorAll('select[name="supplier_id"]').forEach(function(sel) {
                        var opt = document.createElement('option');
                        opt.value = resp.id;
                        opt.textContent = resp.name;
                        opt.selected = true;
                        sel.appendChild(opt);
                    });
                    var modal = bootstrap.Modal.getInstance(document.getElementById('quickAddSupplierModal'));
                    if (modal) modal.hide();
                    form.reset();
                } else {
                    alert('Error: ' + (resp.error || 'Unknown error'));
                }
            } catch(ex) {
                form.submit();
            }
        }
    };
    xhr.send(formData);
});
</script>

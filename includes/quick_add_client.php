<?php
/**
 * Quick Add Client Modal
 * Include this in any page that has a client_id dropdown.
 * Requires: a <select name="client_id"> element on the page.
 *
 * Handles the AJAX POST to create a client and adds it to the dropdown.
 */

// Handle AJAX quick-add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_add_client' && verify_csrf()) {
    $name = trim($_POST['quick_client_name'] ?? '');
    $phone = trim($_POST['quick_client_phone'] ?? '');
    $email = trim($_POST['quick_client_email'] ?? '');

    if ($name) {
        try {
            $stmt = $pdo->prepare("INSERT INTO clients (name, phone, email) VALUES (?,?,?)");
            $stmt->execute([$name, $phone, $email]);
            $new_id = $pdo->lastInsertId();

            // If AJAX, return JSON
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'id' => $new_id, 'name' => $name]);
                exit;
            }

            set_flash('success', 'Client "' . $name . '" created.');
            // Redirect back to same page
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        } catch (Exception $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit;
            }
            set_flash('danger', 'Error creating client: ' . $e->getMessage());
        }
    }
}
?>

<!-- Quick Add Client Modal -->
<div class="modal fade" id="quickAddClientModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form id="quickAddClientForm" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="quick_add_client">
                <div class="modal-header py-2">
                    <h6 class="modal-title"><i class="bi bi-person-plus me-1"></i>Quick Add Client</h6>
                    <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small">Client Name <span class="text-danger">*</span></label>
                        <input type="text" name="quick_client_name" class="form-control form-control-sm" required placeholder="e.g. Kigali Heights Ltd">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Phone</label>
                        <input type="tel" name="quick_client_phone" class="form-control form-control-sm" placeholder="+250 7XX XXX XXX">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Email</label>
                        <input type="email" name="quick_client_email" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Add Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('quickAddClientForm')?.addEventListener('submit', function(e) {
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
                    // Add to all client_id selects on the page
                    document.querySelectorAll('select[name="client_id"]').forEach(function(sel) {
                        var opt = document.createElement('option');
                        opt.value = resp.id;
                        opt.textContent = resp.name;
                        opt.selected = true;
                        sel.appendChild(opt);
                    });
                    // Close modal
                    var modal = bootstrap.Modal.getInstance(document.getElementById('quickAddClientModal'));
                    if (modal) modal.hide();
                    form.reset();
                } else {
                    alert('Error: ' + (resp.error || 'Unknown error'));
                }
            } catch(ex) {
                // Fallback: submit normally
                form.submit();
            }
        }
    };
    xhr.send(formData);
});
</script>

<?php
$page_title = 'Supply Chain Overview';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('supply_chain');

// Quick stats
try {
    $active_pos = (int)$pdo->query("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft','sent','partial')")->fetchColumn();
    $pending_invoices = (int)$pdo->query("SELECT COUNT(*) FROM supplier_invoices WHERE status IN ('pending','partially_paid')")->fetchColumn();
    $recent_deliveries_count = (int)$pdo->query("SELECT COUNT(*) FROM delivery_notes WHERE type='outgoing' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
    $total_suppliers = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
} catch (Exception $e) {
    $active_pos = 0;
    $pending_invoices = 0;
    $recent_deliveries_count = 0;
    $total_suppliers = 0;
}

// Active Purchase Orders
try {
    $stmt = $pdo->query("SELECT po.*, s.name as supplier_name FROM purchase_orders po LEFT JOIN suppliers s ON po.supplier_id=s.id WHERE po.status IN ('draft','sent','partial') ORDER BY po.created_at DESC LIMIT 10");
    $active_po_rows = $stmt->fetchAll();
} catch (Exception $e) {
    $active_po_rows = [];
}

// Pending Supplier Invoices
try {
    $stmt = $pdo->query("SELECT si.*, s.name as supplier_name FROM supplier_invoices si LEFT JOIN suppliers s ON si.supplier_id=s.id WHERE si.status IN ('pending','partially_paid') ORDER BY si.due_date ASC LIMIT 10");
    $pending_inv_rows = $stmt->fetchAll();
} catch (Exception $e) {
    $pending_inv_rows = [];
}

// Recent Deliveries (last 30 days)
try {
    $stmt = $pdo->query("SELECT dn.*, s.name as supplier_name FROM delivery_notes dn LEFT JOIN suppliers s ON dn.supplier_id=s.id WHERE dn.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) ORDER BY dn.created_at DESC LIMIT 10");
    $delivery_rows = $stmt->fetchAll();
} catch (Exception $e) {
    $delivery_rows = [];
}

include __DIR__ . '/../../includes/header.php';
?>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h3 class="text-primary mb-0"><?= $active_pos ?></h3>
                <small class="text-muted">Active POs</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h3 class="text-warning mb-0"><?= $pending_invoices ?></h3>
                <small class="text-muted">Pending Invoices</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h3 class="text-success mb-0"><?= $recent_deliveries_count ?></h3>
                <small class="text-muted">Deliveries (30d)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <h3 class="text-info mb-0"><?= $total_suppliers ?></h3>
                <small class="text-muted">Total Suppliers</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Active Purchase Orders -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-cart-check me-2"></i>Active Purchase Orders</h6>
                <a href="<?= base_url('modules/cash_out/purchase_order.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead><tr><th>Ref#</th><th>Supplier</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($active_po_rows)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No active purchase orders</td></tr>
                        <?php else: foreach ($active_po_rows as $row): ?>
                        <tr>
                            <td><a href="<?= base_url('modules/cash_out/purchase_order.php?action=view&id=' . $row['id']) ?>"><?= e($row['ref_number']) ?></a></td>
                            <td><?= e($row['supplier_name'] ?? 'N/A') ?></td>
                            <td class="text-end"><?= format_rwf($row['total'] ?? 0) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pending Supplier Invoices -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Pending Supplier Invoices</h6>
                <a href="<?= base_url('modules/cash_out/supplier_invoice.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead><tr><th>Ref#</th><th>Supplier</th><th>Due Date</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($pending_inv_rows)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No pending invoices</td></tr>
                        <?php else: foreach ($pending_inv_rows as $row):
                            $is_overdue = isset($row['due_date']) && strtotime($row['due_date']) < time();
                        ?>
                        <tr class="<?= $is_overdue ? 'table-danger' : '' ?>">
                            <td><a href="<?= base_url('modules/cash_out/supplier_invoice.php?action=view&id=' . $row['id']) ?>"><?= e($row['ref_number']) ?></a></td>
                            <td><?= e($row['supplier_name'] ?? 'N/A') ?></td>
                            <td><?= format_date($row['due_date'] ?? '') ?> <?= $is_overdue ? '<span class="badge bg-danger">Overdue</span>' : '' ?></td>
                            <td class="text-end"><?= format_rwf($row['total'] ?? 0) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Deliveries -->
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-box-seam me-2"></i>Recent Deliveries (Last 30 Days)</h6>
                <a href="<?= base_url('modules/cash_out/delivery_note.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-sm mb-0">
                    <thead><tr><th>Ref#</th><th>Supplier</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($delivery_rows)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No recent deliveries</td></tr>
                        <?php else: foreach ($delivery_rows as $row): ?>
                        <tr>
                            <td><?= e($row['ref_number'] ?? 'N/A') ?></td>
                            <td><?= e($row['supplier_name'] ?? 'N/A') ?></td>
                            <td><?= format_date($row['date'] ?? $row['created_at']) ?></td>
                            <td><?= status_badge($row['status'] ?? 'delivered') ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

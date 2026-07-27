<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$current_user = current_user();
$current_page = basename($_SERVER['SCRIPT_NAME'], '.php');
$current_module = '';
if (preg_match('#/modules/([^/]+)/#', $_SERVER['SCRIPT_NAME'], $m)) {
    $current_module = $m[1];
}

// Count alerts for badges
$low_stock_count = 0;
$expiring_contracts = 0;
$pending_petty = 0;
try {
    $low_stock_count = (int)$pdo->query("SELECT COUNT(*) FROM materials WHERE current_stock <= reorder_level")->fetchColumn();
    $expiring_contracts = (int)$pdo->query("SELECT COUNT(*) FROM contracts WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status IN ('active','expiring_soon')")->fetchColumn();
    $pending_petty = (int)$pdo->query("SELECT COUNT(*) FROM petty_cash WHERE status = 'pending'")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Pentti') ?> — Pentti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="d-flex" id="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <a href="<?= base_url('modules/dashboard/index.php') ?>" class="sidebar-brand">
                <img src="<?= base_url('assets/images/logo.png') ?>" alt="Pentti" height="36">
                <span>Pentti</span>
            </a>
            <button class="btn btn-sm btn-link text-light d-lg-none" id="sidebarClose">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <ul class="sidebar-nav">
            <li class="<?= $current_module === 'dashboard' ? 'active' : '' ?>">
                <a href="<?= base_url('modules/dashboard/index.php') ?>">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            </li>

            <li class="<?= $current_module === 'clients' ? 'active' : '' ?>">
                <a href="<?= base_url('modules/clients/index.php') ?>">
                    <i class="bi bi-people"></i> <span>Clients</span>
                </a>
            </li>

            <?php if (has_permission('cash_in') || has_permission('quotation_create') || has_permission('quotation_view') || has_permission('invoice_view')): ?>
            <li class="has-submenu <?= $current_module === 'cash_in' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-arrow-down-circle-fill"></i> <span>Cash In</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'cash_in' ? 'show' : '' ?>">
                    <li class="<?= $current_page === 'quotation' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_in/quotation.php') ?>">Quotations</a>
                    </li>
                    <?php if (has_permission('cash_in') || has_permission('invoice_view') || has_permission('invoice_create')): ?>
                    <li class="<?= $current_page === 'invoice' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_in/invoice.php') ?>">Invoices</a>
                    </li>
                    <?php endif; ?>
                    <?php if (has_permission('cash_in') || has_permission('delivery_note')): ?>
                    <li class="<?= ($current_module === 'cash_in' && $current_page === 'delivery_note') ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_in/delivery_note.php') ?>">Delivery Notes</a>
                    </li>
                    <?php endif; ?>
                    <?php if (has_permission('cash_in') || has_permission('receipt')): ?>
                    <li class="<?= $current_page === 'receipt' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_in/receipt.php') ?>">Receipts</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('cash_out') || has_permission('purchase_order')): ?>
            <li class="has-submenu <?= $current_module === 'cash_out' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-arrow-up-circle-fill"></i> <span>Cash Out</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'cash_out' ? 'show' : '' ?>">
                    <li class="<?= $current_page === 'purchase_order' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/purchase_order.php') ?>">Purchase Orders</a>
                    </li>
                    <li class="<?= $current_page === 'supplier_invoice' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/supplier_invoice.php') ?>">Supplier Invoices</a>
                    </li>
                    <li class="<?= ($current_module === 'cash_out' && $current_page === 'delivery_note') ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/delivery_note.php') ?>">Delivery Notes</a>
                    </li>
                    <li class="<?= $current_page === 'petty_cash' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/petty_cash.php') ?>">
                            Petty Cash
                            <?php if ($pending_petty > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $pending_petty ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $current_page === 'requisition' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/requisition.php') ?>">Requisitions</a>
                    </li>
                    <li class="<?= $current_page === 'proof_of_payment' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/proof_of_payment.php') ?>">Proof of Payment</a>
                    </li>
                    <li class="<?= $current_page === 'memo' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/cash_out/memo.php') ?>">Memos</a>
                    </li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('finance') || has_permission('payments') || has_permission('petty_cash_approval') || has_permission('budget')): ?>
            <li class="has-submenu <?= $current_module === 'finance' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-bank"></i> <span>Finance</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'finance' ? 'show' : '' ?>">
                    <li class="<?= $current_page === 'payments' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/finance/payments.php') ?>">Payments</a>
                    </li>
                    <li class="<?= $current_page === 'petty_cash_approval' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/finance/petty_cash_approval.php') ?>">
                            Petty Cash Approval
                            <?php if ($pending_petty > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $pending_petty ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $current_page === 'budget' ? 'active' : '' ?>">
                        <a href="<?= base_url('modules/finance/budget.php') ?>">Budget</a>
                    </li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('cash_in') || has_permission('finance') || has_permission('report_design')): ?>
            <li class="has-submenu <?= $current_module === 'reports' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-bar-chart-fill"></i> <span>Reports</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'reports' ? 'show' : '' ?>">
                    <li><a href="<?= base_url('modules/reports/design.php') ?>">Design</a></li>
                    <li><a href="<?= base_url('modules/reports/production.php') ?>">Production</a></li>
                    <li><a href="<?= base_url('modules/reports/operations.php') ?>">Operations</a></li>
                    <li><a href="<?= base_url('modules/reports/media.php') ?>">Media</a></li>
                    <li><a href="<?= base_url('modules/reports/finance.php') ?>">Finance</a></li>
                    <li><a href="<?= base_url('modules/reports/pl.php') ?>">Profit & Loss</a></li>
                    <li><a href="<?= base_url('modules/reports/stock.php') ?>">Stock</a></li>
                    <li><a href="<?= base_url('modules/reports/performance.php') ?>">Performance</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('materials')): ?>
            <li class="has-submenu <?= $current_module === 'materials' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-box-seam"></i> <span>Materials</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'materials' ? 'show' : '' ?>">
                    <li><a href="<?= base_url('modules/materials/records.php') ?>">Records</a></li>
                    <li><a href="<?= base_url('modules/materials/stock_movements.php') ?>">Stock Movements</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('cash_out') || has_permission('suppliers') || has_permission('purchase_order')): ?>
            <li class="has-submenu <?= $current_module === 'procurement' ? 'open' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="bi bi-truck"></i> <span>Procurement</span>
                    <i class="bi bi-chevron-down arrow"></i>
                </a>
                <ul class="submenu <?= $current_module === 'procurement' ? 'show' : '' ?>">
                    <li><a href="<?= base_url('modules/procurement/suppliers.php') ?>">Suppliers</a></li>
                    <li><a href="<?= base_url('modules/procurement/supply_chain.php') ?>">Supply Chain</a></li>
                    <li><a href="<?= base_url('modules/procurement/supply_contracts.php') ?>">Supply Contracts</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if (has_permission('stock') || has_permission('materials')): ?>
            <li class="<?= $current_module === 'stock' ? 'active' : '' ?>">
                <a href="<?= base_url('modules/stock/inventory.php') ?>">
                    <i class="bi bi-archive"></i> <span>Stock</span>
                    <?php if ($low_stock_count > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $low_stock_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>

            <?php if (has_permission('cash_out') || has_permission('expenses') || has_permission('finance')): ?>
            <li class="<?= $current_module === 'expenses' ? 'active' : '' ?>">
                <a href="<?= base_url('modules/expenses/monthly_fixed.php') ?>">
                    <i class="bi bi-calendar-check"></i> <span>Monthly Expenses</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (has_permission('contracts')): ?>
            <li class="<?= $current_module === 'legal' ? 'active' : '' ?>">
                <a href="<?= base_url('modules/legal/contracts.php') ?>">
                    <i class="bi bi-shield-check"></i> <span>Legal</span>
                    <?php if ($expiring_contracts > 0): ?>
                        <span class="badge bg-warning text-dark ms-1"><?= $expiring_contracts ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($current_user && $current_user['role'] === 'admin'): ?>
            <li class="mt-3 border-top border-secondary pt-2">
                <a href="<?= base_url('modules/settings.php') ?>">
                    <i class="bi bi-gear"></i> <span>Settings</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center px-3 py-2">
                <i class="bi bi-person-circle me-2"></i>
                <div class="small">
                    <div class="fw-bold"><?= e($current_user['name'] ?? '') ?></div>
                    <div class="text-muted"><?= e(ucfirst($current_user['role'] ?? '')) ?></div>
                </div>
                <a href="<?= base_url('modules/auth/logout.php') ?>" class="ms-auto text-light" title="Logout">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div id="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-3 sticky-top">
            <button class="btn btn-sm btn-outline-secondary me-3" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <h5 class="mb-0 text-dark"><?= e($page_title ?? 'Dashboard') ?></h5>
            <div class="ms-auto d-flex align-items-center gap-2">
                <?php if ($low_stock_count > 0): ?>
                <a href="<?= base_url('modules/stock/inventory.php') ?>" class="btn btn-sm btn-outline-danger" title="Low stock items">
                    <i class="bi bi-exclamation-triangle"></i> <?= $low_stock_count ?> Low Stock
                </a>
                <?php endif; ?>
                <span class="text-muted small"><?= date('d/m/Y') ?></span>
            </div>
        </nav>

        <div class="content-area p-4">
            <?php
            $flash = get_flash();
            if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

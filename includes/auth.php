<?php
/**
 * Authentication & Role-Based Access Control
 */

session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if user is logged in
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Require login — redirect if not authenticated
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('modules/auth/login.php'));
        exit;
    }
}

/**
 * Role-based permission matrix
 */
function get_permissions(): array
{
    return [
        'admin' => ['*'],
        'finance' => [
            'dashboard', 'cash_in', 'cash_out', 'finance', 'reports',
            'expenses', 'quotation', 'invoice', 'delivery_note', 'receipt',
            'purchase_order', 'supplier_invoice', 'petty_cash', 'requisition',
            'proof_of_payment', 'memo', 'payments', 'petty_cash_approval', 'budget',
            'report_design', 'report_production', 'report_operations', 'report_media',
            'report_finance', 'report_pl', 'report_stock', 'report_performance',
        ],
        'operations' => [
            'dashboard', 'cash_in_view', 'quotation_view', 'invoice_view',
            'quotation_create', 'invoice_create',
            'delivery_note', 'stock', 'materials',
        ],
        'legal' => [
            'dashboard', 'contracts', 'memo_view',
        ],
        'procurement' => [
            'dashboard', 'suppliers', 'purchase_order', 'supply_chain',
            'supply_contracts', 'materials',
        ],
        'design' => [
            'dashboard', 'quotation_create', 'quotation_view',
        ],
        'media' => [
            'dashboard', 'quotation_create', 'quotation_view', 'memo_view',
        ],
    ];
}

/**
 * Check if current user has permission for a module
 */
function has_permission(string $module): bool
{
    $user = current_user();
    if (!$user) return false;

    $role = $user['role'];
    $perms = get_permissions();
    $rolePerms = $perms[$role] ?? [];

    if (in_array('*', $rolePerms)) return true;
    return in_array($module, $rolePerms);
}

/**
 * Require permission — show 403 if unauthorized
 */
function require_permission(string $module): void
{
    require_login();
    if (!has_permission($module)) {
        http_response_code(403);
        include __DIR__ . '/header.php';
        echo '<div class="container-fluid py-4"><div class="alert alert-danger">';
        echo '<h4><i class="bi bi-shield-exclamation me-2"></i>Access Denied</h4>';
        echo '<p>You do not have permission to access this module.</p>';
        echo '</div></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

/**
 * Check if sidebar menu should be visible for current user
 */
function can_see_menu(string $module): bool
{
    return has_permission($module);
}

<?php
/**
 * Helper functions for Pentti Business Management System
 */

/**
 * Format amount as RWF currency
 */
function format_rwf($amount): string
{
    return 'RWF ' . number_format((float)$amount, 0, '.', ',');
}

/**
 * Format date as DD/MM/YYYY
 */
function format_date($date): string
{
    if (empty($date)) return '';
    $ts = is_numeric($date) ? $date : strtotime($date);
    return date('d/m/Y', $ts);
}

/**
 * Format datetime as DD/MM/YYYY HH:MM
 */
function format_datetime($datetime): string
{
    if (empty($datetime)) return '';
    return date('d/m/Y H:i', strtotime($datetime));
}

/**
 * Generate sequential reference number
 * Format: PREFIX-YYYY-0001
 */
function generate_ref(PDO $pdo, string $prefix, string $table, string $ref_column = 'ref_number'): string
{
    $year = date('Y');
    $pattern = $prefix . '-' . $year . '-%';
    $stmt = $pdo->prepare("SELECT {$ref_column} FROM {$table} WHERE {$ref_column} LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$pattern]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $parts = explode('-', $last);
        $num = (int)end($parts) + 1;
    } else {
        $num = 1;
    }

    return $prefix . '-' . $year . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

/**
 * Convert amount to words (RWF)
 */
function rwf_in_words($amount): string
{
    $amount = (int)round((float)$amount);
    if ($amount === 0) return 'Zero Rwandan Francs only';

    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
             'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
             'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    $numToWords = function ($n) use (&$numToWords, $ones, $tens) {
        if ($n < 0) return 'Negative ' . $numToWords(-$n);
        if ($n === 0) return '';
        if ($n < 20) return $ones[$n];
        if ($n < 100) return $tens[(int)($n / 10)] . ($n % 10 ? '-' . $ones[$n % 10] : '');
        if ($n < 1000) return $ones[(int)($n / 100)] . ' Hundred' . ($n % 100 ? ' and ' . $numToWords($n % 100) : '');
        if ($n < 1000000) return $numToWords((int)($n / 1000)) . ' Thousand' . ($n % 1000 ? ' ' . $numToWords($n % 1000) : '');
        if ($n < 1000000000) return $numToWords((int)($n / 1000000)) . ' Million' . ($n % 1000000 ? ' ' . $numToWords($n % 1000000) : '');
        return $numToWords((int)($n / 1000000000)) . ' Billion' . ($n % 1000000000 ? ' ' . $numToWords($n % 1000000000) : '');
    };

    return $numToWords($amount) . ' Rwandan Francs only';
}

/**
 * Get a system setting value
 */
function get_setting(string $key, string $default = ''): string
{
    global $settings;
    return $settings[$key] ?? $default;
}

/**
 * Generate CSRF token
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Verify CSRF token
 */
function verify_csrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return true;
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Set flash message
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Sanitize output
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Get status badge HTML
 */
function status_badge(string $status): string
{
    $colors = [
        'draft' => 'secondary', 'sent' => 'info', 'approved' => 'success',
        'rejected' => 'danger', 'converted' => 'primary', 'pending' => 'warning',
        'partially_paid' => 'info', 'paid' => 'success', 'overdue' => 'danger',
        'partial' => 'info', 'received' => 'success', 'cancelled' => 'secondary',
        'delivered' => 'success', 'returned' => 'danger', 'disbursed' => 'primary',
        'fulfilled' => 'success', 'active' => 'success', 'expiring_soon' => 'warning',
        'expired' => 'danger', 'terminated' => 'secondary',
        'low' => 'secondary', 'normal' => 'info', 'high' => 'warning', 'urgent' => 'danger',
    ];
    $color = $colors[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge bg-' . $color . '">' . e($label) . '</span>';
}

/**
 * Print button HTML
 */
function print_button(string $url, string $label = 'Print'): string
{
    return '<a href="' . e($url) . '" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>' . e($label) . '</a>';
}

/**
 * Pagination helper
 */
function paginate(PDO $pdo, string $countQuery, array $params, int $perPage = 25): array
{
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $page = max(1, (int)($_GET['page'] ?? 1));
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

/**
 * Render pagination links
 */
function pagination_links(array $pagination, string $baseUrl = ''): string
{
    if ($pagination['total_pages'] <= 1) return '';

    $params = $_GET;
    $html = '<nav><ul class="pagination pagination-sm justify-content-end mb-0">';

    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $params['page'] = $i;
        $active = $i === $pagination['current'] ? ' active' : '';
        $qs = http_build_query($params);
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . '?' . $qs . '">' . $i . '</a></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Base URL helper
 */
function base_url(string $path = ''): string
{
    $script = dirname($_SERVER['SCRIPT_NAME']);
    // Find the pentti-cash root
    $pos = strpos($script, '/modules');
    if ($pos !== false) {
        $base = substr($script, 0, $pos);
    } else {
        $pos = strpos($script, '/print');
        if ($pos !== false) {
            $base = substr($script, 0, $pos);
        } else {
            $base = $script;
        }
    }
    $base = rtrim($base, '/');
    return $base . '/' . ltrim($path, '/');
}

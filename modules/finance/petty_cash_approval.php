<?php
$page_title = 'Petty Cash Approval';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_permission('petty_cash_approval');

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';
    $pc_id = (int)($_POST['id'] ?? 0);

    if ($post_action === 'approve' && $pc_id) {
        try {
            $pdo->beginTransaction();

            // Update petty cash status
            $pdo->prepare("UPDATE petty_cash SET status='approved', approved_by=?, approved_at=NOW() WHERE id=? AND status='pending'")
                ->execute([$_SESSION['user_id'], $pc_id]);

            // Fetch the petty cash record
            $stmt = $pdo->prepare("SELECT * FROM petty_cash WHERE id=?");
            $stmt->execute([$pc_id]);
            $pc = $stmt->fetch();

            if ($pc) {
                // Auto-create proof of payment record
                $pop_ref = generate_ref($pdo, 'PNT-POP', 'proofs_of_payment');
                $pdo->prepare("INSERT INTO proofs_of_payment (ref_number, type, related_id, related_type, date, amount, payment_method, reference, paid_by, paid_to, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([
                        $pop_ref,
                        'outgoing',
                        $pc_id,
                        'petty_cash',
                        date('Y-m-d'),
                        $pc['amount'],
                        'cash',
                        $pc['ref_number'] ?? '',
                        get_setting('company_name', 'Pentti'),
                        $pc['requested_by_name'] ?? ($pc['purpose'] ?? ''),
                        'Approved petty cash: ' . ($pc['purpose'] ?? '')
                    ]);
            }

            $pdo->commit();
            set_flash('success', 'Petty cash request approved and proof of payment created.');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
        header('Location: petty_cash_approval.php');
        exit;
    }

    if ($post_action === 'reject' && $pc_id) {
        $reject_reason = trim($_POST['reject_reason'] ?? '');
        try {
            $pdo->prepare("UPDATE petty_cash SET status='rejected', approved_by=?, approved_at=NOW(), notes=CONCAT(COALESCE(notes,''), CONCAT('\nRejected: ', ?)) WHERE id=? AND status='pending'")
                ->execute([$_SESSION['user_id'], $reject_reason, $pc_id]);
            set_flash('success', 'Petty cash request rejected.');
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
        header('Location: petty_cash_approval.php');
        exit;
    }
}

// Fetch pending requests
$pending = $pdo->query("SELECT pc.*, u.name as requested_by_name FROM petty_cash pc LEFT JOIN users u ON pc.requested_by=u.id WHERE pc.status='pending' ORDER BY pc.created_at ASC")->fetchAll();

// Fetch history (approved/rejected)
$search = trim($_GET['search'] ?? '');
$history_where = "pc.status IN ('approved','rejected')";
$history_params = [];
if ($search) {
    $history_where .= " AND (pc.ref_number LIKE ? OR pc.purpose LIKE ? OR u.name LIKE ?)";
    $history_params[] = "%$search%";
    $history_params[] = "%$search%";
    $history_params[] = "%$search%";
}

$pagination = paginate($pdo, "SELECT COUNT(*) FROM petty_cash pc LEFT JOIN users u ON pc.requested_by=u.id WHERE $history_where", $history_params);
$stmt = $pdo->prepare("SELECT pc.*, u.name as requested_by_name, a.name as approved_by_name FROM petty_cash pc LEFT JOIN users u ON pc.requested_by=u.id LEFT JOIN users a ON pc.approved_by=a.id WHERE $history_where ORDER BY pc.approved_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
$stmt->execute($history_params);
$history = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<!-- Pending Requests -->
<div class="card mb-4">
    <div class="card-header bg-warning bg-opacity-10 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>Pending Approval <span class="badge bg-warning text-dark ms-1"><?= count($pending) ?></span></h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Ref#</th>
                    <th>Requested By</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th class="text-end">Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending)): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-check-circle"></i><p>No pending requests</p></div></td></tr>
                <?php else: foreach ($pending as $row): ?>
                <tr>
                    <td><?= e($row['ref_number'] ?? 'N/A') ?></td>
                    <td><?= e($row['requested_by_name'] ?? 'Unknown') ?></td>
                    <td><?= e($row['purpose'] ?? '') ?></td>
                    <td><?= format_date($row['date'] ?? $row['created_at']) ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <form method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success" data-confirm="Approve this request?"><i class="bi bi-check-lg me-1"></i>Approve</button>
                            </form>
                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $row['id'] ?>"><i class="bi bi-x-lg me-1"></i>Reject</button>

                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectModal<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <div class="modal-header">
                                                <h6 class="modal-title">Reject Request</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label class="form-label">Reason (optional)</label>
                                                <textarea name="reject_reason" class="form-control" rows="3"></textarea>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Approval History -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Approval History</h6>
        <form class="d-flex gap-2" method="GET">
            <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search history..." value="<?= e($search) ?>">
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead>
                <tr>
                    <th>Ref#</th>
                    <th>Requested By</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th>Actioned By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-clock-history"></i><p>No history</p></div></td></tr>
                <?php else: foreach ($history as $row): ?>
                <tr>
                    <td><?= e($row['ref_number'] ?? 'N/A') ?></td>
                    <td><?= e($row['requested_by_name'] ?? 'Unknown') ?></td>
                    <td><?= e($row['purpose'] ?? '') ?></td>
                    <td class="text-end fw-bold"><?= format_rwf($row['amount']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td><?= e($row['approved_by_name'] ?? '') ?></td>
                    <td><?= format_datetime($row['approved_at'] ?? '') ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer bg-white"><?= pagination_links($pagination) ?></div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

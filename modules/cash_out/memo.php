<?php
$page_title = 'Memos';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $to_department = trim($_POST['to_department']);
        $subject = trim($_POST['subject']);
        $body = trim($_POST['body']);
        $priority = $_POST['priority'] ?? 'normal';
        $date = $_POST['date'];

        try {
            if ($post_action === 'create') {
                $ref = generate_ref($pdo, 'PNT-MEM', 'memos');
                $stmt = $pdo->prepare("INSERT INTO memos (ref_number, from_user_id, to_department, subject, body, priority, date) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$ref, $_SESSION['user_id'], $to_department, $subject, $body, $priority, $date]);
                $memo_id = $pdo->lastInsertId();
            } else {
                $memo_id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE memos SET to_department=?, subject=?, body=?, priority=?, date=? WHERE id=?");
                $stmt->execute([$to_department, $subject, $body, $priority, $date, $memo_id]);
            }
            set_flash('success', 'Memo ' . ($post_action === 'create' ? 'created' : 'updated') . '.');
            header('Location: memo.php?action=view&id=' . $memo_id);
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error: ' . $e->getMessage());
        }
    }

    if ($post_action === 'delete') {
        $pdo->prepare("DELETE FROM memos WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Memo deleted.');
        header('Location: memo.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';

// ===== VIEW =====
if ($action === 'view' && $id):
    $stmt = $pdo->prepare("SELECT m.*, u.name as from_name, u.role as from_role FROM memos m JOIN users u ON m.from_user_id=u.id WHERE m.id=?");
    $stmt->execute([$id]);
    $memo = $stmt->fetch();
    if (!$memo) { echo '<div class="alert alert-danger">Not found.</div>'; include __DIR__ . '/../../includes/footer.php'; exit; }

    $priority_colors = ['low' => 'secondary', 'normal' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
    $priority_color = $priority_colors[$memo['priority']] ?? 'secondary';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="memo.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?= print_button(base_url('print/memo.php?id=' . $memo['id'])) ?>
        <?php if ($memo['from_user_id'] == $_SESSION['user_id']): ?>
        <a href="memo.php?action=edit&id=<?= $memo['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= e($memo['ref_number']) ?></h5>
            <?= status_badge($memo['priority']) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="border-start border-4 border-<?= $priority_color ?> ps-3 mb-4">
            <table class="table table-borderless table-sm mb-0" style="max-width:500px;">
                <tr><td class="fw-bold" style="width:100px;">From:</td><td><?= e($memo['from_name']) ?> (<?= e(ucfirst($memo['from_role'])) ?>)</td></tr>
                <tr><td class="fw-bold">To:</td><td><?= e($memo['to_department']) ?> Department</td></tr>
                <tr><td class="fw-bold">Date:</td><td><?= format_date($memo['date']) ?></td></tr>
                <tr><td class="fw-bold">Subject:</td><td class="fw-bold"><?= e($memo['subject']) ?></td></tr>
            </table>
        </div>
        <hr>
        <div class="memo-body" style="min-height:200px;white-space:pre-wrap;line-height:1.8;">
<?= nl2br(e($memo['body'])) ?>
        </div>
    </div>
</div>

<?php
// ===== CREATE / EDIT =====
elseif ($action === 'create' || $action === 'edit'):
    $memo = null;
    if ($action === 'edit' && $id) { $stmt = $pdo->prepare("SELECT * FROM memos WHERE id=?"); $stmt->execute([$id]); $memo = $stmt->fetch(); }
?>
<div class="card">
    <div class="card-header bg-white"><h6 class="mb-0"><?= $action === 'edit' ? 'Edit' : 'New' ?> Memo</h6></div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($memo): ?><input type="hidden" name="id" value="<?= $memo['id'] ?>"><?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">To Department</label>
                    <select name="to_department" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach (['Administration','Finance','Operations','Procurement','Design','Media','Legal','Production','All Departments'] as $d): ?>
                        <option value="<?= $d ?>" <?= ($memo && $memo['to_department'] === $d) ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= e($memo['date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="col-md-2">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select" required>
                        <?php foreach (['low','normal','high','urgent'] as $p): ?>
                        <option value="<?= $p ?>" <?= ($memo && $memo['priority'] === $p) ? 'selected' : ((!$memo && $p === 'normal') ? 'selected' : '') ?>><?= ucfirst($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" value="<?= e($memo['subject'] ?? '') ?>" required></div>
            </div>
            <div class="mb-3">
                <label class="form-label">Body</label>
                <textarea name="body" class="form-control" rows="12" required><?= e($memo['body'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Memo</button>
            <a href="memo.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php
// ===== LIST =====
else:
    $search = trim($_GET['search'] ?? '');
    $priority_filter = $_GET['priority'] ?? '';
    $where = "1=1"; $params = [];
    if ($search) { $where .= " AND (m.ref_number LIKE ? OR m.subject LIKE ? OR m.to_department LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
    if ($priority_filter) { $where .= " AND m.priority = ?"; $params[] = $priority_filter; }

    $pagination = paginate($pdo, "SELECT COUNT(*) FROM memos m JOIN users u ON m.from_user_id=u.id WHERE $where", $params);
    $stmt = $pdo->prepare("SELECT m.*, u.name as from_name FROM memos m JOIN users u ON m.from_user_id=u.id WHERE $where ORDER BY m.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" class="form-control form-control-sm search-bar" placeholder="Search..." value="<?= e($search) ?>">
        <select name="priority" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Priority</option>
            <?php foreach (['low','normal','high','urgent'] as $p): ?>
            <option value="<?= $p ?>" <?= $priority_filter === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="memo.php?action=create" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>New Memo</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover table-striped data-table mb-0">
            <thead><tr><th>Ref#</th><th>From</th><th>To Dept</th><th>Subject</th><th>Date</th><th>Priority</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-envelope"></i><p>No memos found</p></div></td></tr>
                <?php else: foreach ($rows as $row): ?>
                <?php $row_colors = ['urgent' => 'table-danger', 'high' => 'table-warning']; ?>
                <tr class="<?= $row_colors[$row['priority']] ?? '' ?>">
                    <td><a href="memo.php?action=view&id=<?= $row['id'] ?>"><?= e($row['ref_number']) ?></a></td>
                    <td><?= e($row['from_name']) ?></td>
                    <td><?= e($row['to_department']) ?></td>
                    <td><?= e(mb_strimwidth($row['subject'], 0, 50, '...')) ?></td>
                    <td><?= format_date($row['date']) ?></td>
                    <td><?= status_badge($row['priority']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="memo.php?action=view&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <?= print_button(base_url('print/memo.php?id=' . $row['id'])) ?>
                            <?php if ($row['from_user_id'] == $_SESSION['user_id']): ?>
                            <a href="memo.php?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn btn-sm btn-outline-danger btn-action" data-confirm="Delete this memo?"><i class="bi bi-trash"></i></button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?><div class="card-footer bg-white"><?= pagination_links($pagination) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

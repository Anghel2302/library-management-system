<?php
/* Full borrowing history, with filters and "mark fine as paid" */
require_once 'includes/auth.php';
$page_title = 'Transactions';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_id'])) {
    check_csrf();
    $pdo->prepare('UPDATE transactions SET fine_paid = 1 WHERE id = ?')->execute([(int)$_POST['pay_id']]);
    flash('success', 'Fine marked as paid.');
    redirect('transactions.php?' . http_build_query($_GET));
}

$status = $_GET['status'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';

$where = [];
$params = [];
if ($status === 'Borrowed' || $status === 'Returned') {
    $where[] = 't.status = ?';
    $params[] = $status;
} elseif ($status === 'Unpaid') {
    $where[] = 't.fine > 0 AND t.fine_paid = 0';
}
if ($from) { $where[] = 't.date_borrowed >= ?'; $params[] = $from; }
if ($to)   { $where[] = 't.date_borrowed <= ?'; $params[] = $to; }

$sql = "SELECT t.*, b.title, m.fullname, m.member_no, u.fullname AS issued_name
          FROM transactions t
          JOIN books b   ON b.id = t.book_id
          JOIN members m ON m.id = t.member_id
          LEFT JOIN users u ON u.id = t.issued_by"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY t.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white">
        <form class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-0">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <?php foreach (['Borrowed', 'Returned', 'Unpaid' => 'Unpaid fines'] as $k => $v):
                        $val = is_int($k) ? $v : $k; ?>
                        <option value="<?= $val ?>" <?= $status === $val ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">Borrowed from</label>
                <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">to</label>
                <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                <a href="transactions.php" class="btn btn-light">Clear</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>#</th><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th><th>Issued by</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td><?= e($r['fullname']) ?><br><small class="text-muted"><?= e($r['member_no']) ?></small></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= nice_date($r['date_borrowed']) ?></td>
                    <td><?= nice_date($r['due_date']) ?></td>
                    <td><?= nice_date($r['date_returned']) ?></td>
                    <td class="text-nowrap">
                        <?php if ($r['fine'] > 0): ?>
                            <?= peso($r['fine']) ?>
                            <?php if ($r['fine_paid']): ?>
                                <span class="badge bg-success">Paid</span>
                            <?php else: ?>
                                <form method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="pay_id" value="<?= $r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-success py-0">Mark paid</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['status'] === 'Returned'): ?><span class="badge bg-success">Returned</span>
                        <?php elseif ($r['due_date'] < date('Y-m-d')): ?><span class="badge bg-danger">Overdue</span>
                        <?php else: ?><span class="badge bg-info">Borrowed</span><?php endif; ?>
                    </td>
                    <td><small><?= e($r['issued_name']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted">No transactions found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

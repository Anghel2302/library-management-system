<?php
require_once 'includes/auth.php';
$page_title = 'Dashboard';

$total_titles   = $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$total_copies   = $pdo->query('SELECT COALESCE(SUM(total_copies),0) FROM books')->fetchColumn();
$total_members  = $pdo->query("SELECT COUNT(*) FROM members WHERE status='Active'")->fetchColumn();
$borrowed       = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='Borrowed'")->fetchColumn();
$overdue        = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='Borrowed' AND due_date < CURDATE()")->fetchColumn();
$unpaid_fines   = $pdo->query("SELECT COALESCE(SUM(fine),0) FROM transactions WHERE fine > 0 AND fine_paid = 0")->fetchColumn();

$recent = $pdo->query(
    "SELECT t.*, b.title, m.fullname
       FROM transactions t
       JOIN books b   ON b.id = t.book_id
       JOIN members m ON m.id = t.member_id
      ORDER BY t.id DESC LIMIT 8"
)->fetchAll();

$due_today = $pdo->query(
    "SELECT t.due_date, b.title, m.fullname
       FROM transactions t
       JOIN books b   ON b.id = t.book_id
       JOIN members m ON m.id = t.member_id
      WHERE t.status='Borrowed' AND t.due_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 2 DAY
      ORDER BY t.due_date"
)->fetchAll();

include 'includes/header.php';

$cards = [
    ['Book Titles',    $total_titles . ' <small>(' . $total_copies . ' copies)</small>', 'journal-bookmark', 'primary'],
    ['Active Members', $total_members, 'people',               'success'],
    ['Borrowed Now',   $borrowed,      'box-arrow-right',      'info'],
    ['Overdue',        $overdue,       'exclamation-triangle', 'danger'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $c): ?>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card bg-<?= $c[3] ?> p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase"><?= $c[0] ?></div>
                    <h3><?= $c[1] ?></h3>
                </div>
                <i class="bi bi-<?= $c[2] ?> icon"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Recent Transactions</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Book</th><th>Member</th><th>Borrowed</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= e($r['title']) ?></td>
                            <td><?= e($r['fullname']) ?></td>
                            <td><?= nice_date($r['date_borrowed']) ?></td>
                            <td><?= nice_date($r['due_date']) ?></td>
                            <td>
                                <?php if ($r['status'] === 'Returned'): ?>
                                    <span class="badge bg-success">Returned</span>
                                <?php elseif ($r['due_date'] < date('Y-m-d')): ?>
                                    <span class="badge bg-danger">Overdue</span>
                                <?php else: ?>
                                    <span class="badge bg-info">Borrowed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td colspan="5" class="text-center text-muted">No transactions yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Due in the Next 2 Days</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($due_today as $d): ?>
                    <li class="list-group-item">
                        <div class="fw-semibold"><?= e($d['title']) ?></div>
                        <small class="text-muted"><?= e($d['fullname']) ?> · <?= nice_date($d['due_date']) ?></small>
                    </li>
                <?php endforeach; ?>
                <?php if (!$due_today): ?><li class="list-group-item text-muted">Nothing due soon.</li><?php endif; ?>
            </ul>
        </div>
        <div class="card p-3">
            <div class="small text-uppercase text-muted">Unpaid Fines</div>
            <h3 class="text-danger m-0"><?= peso($unpaid_fines) ?></h3>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
